<#
.SYNOPSIS
    Copia de seguridad de la base de datos del inventario (mysqldump + gzip + rotacion).

.DESCRIPTION
    - Lee DB_HOST, DB_NAME, DB_USER y DB_PASS del .env de la raiz del proyecto.
      Si existen BACKUP_DB_USER / BACKUP_DB_PASS en el .env, usa esos (recomendado:
      un usuario solo para copias, con SELECT, SHOW VIEW, TRIGGER y LOCK TABLES).
    - La contrasena NO se pasa por la linea de comandos: se escribe en un fichero
      temporal con acceso solo para el usuario actual y se borra al terminar.
    - Guarda inventario_db_AAAA-MM-DD_HHmmss.sql.gz en una carpeta FUERA del proyecto.
    - Borra las copias mas antiguas que -DiasRetencion.
    - Escribe un registro en backup.log dentro de la carpeta de destino.

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File scripts\backup-db.ps1
    powershell -ExecutionPolicy Bypass -File scripts\backup-db.ps1 -Destino D:\Copias -DiasRetencion 30
#>
param(
    [string]$Destino = (Join-Path $env:USERPROFILE 'Backups\inventario'),
    [int]$DiasRetencion = 14,
    [string]$MysqlDump = 'C:\xampp\mysql\bin\mysqldump.exe'
)

$ErrorActionPreference = 'Stop'
$raiz = Split-Path -Parent $PSScriptRoot
$log  = Join-Path $Destino 'backup.log'

function Escribir-Log([string]$texto) {
    $linea = '{0} {1}' -f (Get-Date -Format 'yyyy-MM-dd HH:mm:ss'), $texto
    Write-Host $linea
    if (Test-Path $Destino) { Add-Content -Path $log -Value $linea }
}

function Leer-Env([string]$ruta) {
    $valores = @{}
    foreach ($linea in Get-Content -Path $ruta -Encoding UTF8) {
        $l = $linea.Trim()
        if ($l -eq '' -or $l.StartsWith('#')) { continue }
        $i = $l.IndexOf('=')
        if ($i -lt 1) { continue }
        $clave = $l.Substring(0, $i).Trim()
        $valor = $l.Substring($i + 1).Trim()
        if ($valor.Length -ge 2 -and (
                ($valor.StartsWith('"') -and $valor.EndsWith('"')) -or
                ($valor.StartsWith("'") -and $valor.EndsWith("'")))) {
            $valor = $valor.Substring(1, $valor.Length - 2)
        }
        $valores[$clave] = $valor
    }
    return $valores
}

$defaults = $null
$sql = $null
$gz  = $null

try {
    if (-not (Test-Path $MysqlDump)) { throw "No se encuentra mysqldump en $MysqlDump (usa -MysqlDump)." }

    $rutaEnv = Join-Path $raiz '.env'
    $cfg = @{}
    if (Test-Path $rutaEnv) { $cfg = Leer-Env $rutaEnv }

    $servidor = if ($cfg['DB_HOST']) { $cfg['DB_HOST'] } else { 'localhost' }
    $base     = if ($cfg['DB_NAME']) { $cfg['DB_NAME'] } else { 'inventario_db' }
    if ($cfg['BACKUP_DB_USER']) {
        $usuario = $cfg['BACKUP_DB_USER']; $clave = $cfg['BACKUP_DB_PASS']
    } else {
        $usuario = if ($cfg['DB_USER']) { $cfg['DB_USER'] } else { 'root' }
        $clave   = $cfg['DB_PASS']
    }

    New-Item -ItemType Directory -Force -Path $Destino | Out-Null

    $marca = Get-Date -Format 'yyyy-MM-dd_HHmmss'
    $sql = Join-Path $Destino "$base`_$marca.sql"
    $gz  = "$sql.gz"

    # Fichero de credenciales temporal (la contrasena no viaja en la linea de comandos)
    $defaults = Join-Path ([System.IO.Path]::GetTempPath()) ("inv-backup-{0}.cnf" -f [guid]::NewGuid().ToString('N'))
    New-Item -ItemType File -Path $defaults | Out-Null
    & icacls $defaults /inheritance:r /grant:r "$($env:USERNAME):(R,W)" | Out-Null
    $claveEsc = ($clave -replace '\\', '\\\\') -replace '"', '\"'
    $contenido = "[client]`r`nuser=$usuario`r`npassword=`"$claveEsc`"`r`nhost=$servidor`r`n"
    [System.IO.File]::WriteAllText($defaults, $contenido, (New-Object System.Text.UTF8Encoding($false)))

    # --result-file evita la codificacion de las redirecciones de PowerShell (corromperia las tildes)
    $parametros = @(
        "--defaults-extra-file=$defaults",
        '--single-transaction', '--routines', '--triggers',
        '--default-character-set=utf8mb4',
        "--result-file=$sql",
        $base
    )
    & $MysqlDump @parametros
    if ($LASTEXITCODE -ne 0) { throw "mysqldump termino con codigo $LASTEXITCODE." }

    # Comprobar que el volcado esta completo
    $cola = Get-Content -Path $sql -Tail 3 -Encoding UTF8
    if (-not (($cola -join "`n") -match 'Dump completed')) { throw 'El volcado parece incompleto (falta la linea final).' }

    # Comprimir y borrar el .sql sin comprimir
    $entrada = [System.IO.File]::OpenRead($sql)
    $salida  = [System.IO.File]::Create($gz)
    $zip     = New-Object System.IO.Compression.GZipStream($salida, [System.IO.Compression.CompressionMode]::Compress)
    $entrada.CopyTo($zip)
    $zip.Dispose(); $salida.Dispose(); $entrada.Dispose()
    Remove-Item $sql -Force

    $kb = [math]::Round((Get-Item $gz).Length / 1KB, 1)
    Escribir-Log "OK  copia creada: $gz ($kb KB)"

    # Rotacion
    $limite = (Get-Date).AddDays(-$DiasRetencion)
    $viejas = Get-ChildItem -Path $Destino -Filter "$base`_*.sql.gz" |
              Where-Object { $_.LastWriteTime -lt $limite }
    foreach ($v in $viejas) {
        Remove-Item $v.FullName -Force
        Escribir-Log "OK  copia antigua borrada: $($v.Name)"
    }
    exit 0
}
catch {
    if ($sql -and (Test-Path $sql)) { Remove-Item $sql -Force -ErrorAction SilentlyContinue }
    if ($gz  -and (Test-Path $gz))  { Remove-Item $gz  -Force -ErrorAction SilentlyContinue }
    Escribir-Log "ERROR $($_.Exception.Message)"
    exit 1
}
finally {
    if ($defaults -and (Test-Path $defaults)) { Remove-Item $defaults -Force -ErrorAction SilentlyContinue }
}
