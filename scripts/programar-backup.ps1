<#
.SYNOPSIS
    Programa en Windows una copia diaria de la base de datos (Programador de tareas).

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File scripts\programar-backup.ps1
    powershell -ExecutionPolicy Bypass -File scripts\programar-backup.ps1 -Hora 03:30
    powershell -ExecutionPolicy Bypass -File scripts\programar-backup.ps1 -Quitar
#>
param(
    [string]$Hora = '02:00',
    [string]$Nombre = 'Inventario - copia de seguridad',
    [switch]$Quitar
)

$ErrorActionPreference = 'Stop'

if ($Quitar) {
    Unregister-ScheduledTask -TaskName $Nombre -Confirm:$false
    Write-Host "Tarea '$Nombre' eliminada."
    exit 0
}

$script = Join-Path $PSScriptRoot 'backup-db.ps1'
$accion = New-ScheduledTaskAction -Execute 'powershell.exe' `
    -Argument "-NoProfile -ExecutionPolicy Bypass -File `"$script`""
$disparador = New-ScheduledTaskTrigger -Daily -At $Hora
# Si el equipo estaba apagado a esa hora, la copia se hace en cuanto se enciende
$ajustes = New-ScheduledTaskSettingsSet -StartWhenAvailable -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries

Register-ScheduledTask -TaskName $Nombre -Action $accion -Trigger $disparador -Settings $ajustes `
    -Description 'Copia diaria de la base de datos del inventario (scripts\backup-db.ps1).' -Force | Out-Null

Write-Host "Tarea '$Nombre' creada: todos los dias a las $Hora."
Write-Host "Probarla ahora:  Start-ScheduledTask -TaskName '$Nombre'"
