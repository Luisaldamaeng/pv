# noche.ps1 - Corrida nocturna desatendida del modulo caja y cajeros
# Uso (fuera de opencode, en PowerShell):
#   powershell -ExecutionPolicy Bypass -File C:\xampp\htdocs\PV\noche.ps1

$ErrorActionPreference = "Continue"
$dir = "C:\xampp\htdocs\PV"
$tareasFile = Join-Path $dir "openspec\changes\add-caja-cajeros\tasks.md"
$logFile = Join-Path $dir "noche.log"
$maxIteraciones = 50
$maxFallosSeguidos = 5
$fallos = 0
$modelo = "opencode/mimo-v2.6-flash-free"

function Log([string]$msg) {
    $linea = "[{0}] {1}" -f (Get-Date -Format "yyyy-MM-dd HH:mm:ss"), $msg
    Add-Content -Path $logFile -Value $linea -Encoding UTF8
    Write-Host $linea
}

# Impedir que la PC se duerma mientras corre el script (sin admin)
Add-Type -TypeDefinition @"
using System;
using System.Runtime.InteropServices;
public class SleepBlocker {
    [DllImport("kernel32.dll")]
    public static extern uint SetThreadExecutionState(uint esFlags);
    public const uint ES_CONTINUOUS = 0x80000000;
    public const uint ES_SYSTEM_REQUIRED = 0x00000001;
}
"@ -ErrorAction SilentlyContinue
try {
    [SleepBlocker]::SetThreadExecutionState([SleepBlocker]::ES_CONTINUOUS -bor [SleepBlocker]::ES_SYSTEM_REQUIRED) | Out-Null
    Log "Sistema en modo despierto (no se dormira mientras corre el script)"
} catch {
    Log "Aviso: no se pudo bloquear el sueño del sistema; usa powercfg manualmente"
}

Set-Location $dir

Log "=== Inicio corrida nocturna add-caja-cajeros (modelo: $modelo) ==="

for ($i = 1; $i -le $maxIteraciones; $i++) {
    if (-not (Test-Path $tareasFile)) {
        Log "ERROR: no existe $tareasFile. Fin."
        break
    }

    $contenido = Get-Content -Path $tareasFile -Raw -Encoding UTF8
    $pendientes = ([regex]::Matches($contenido, '- \[ \]')).Count
    $completadas = ([regex]::Matches($contenido, '- \[x\]')).Count

    Log "Iteracion $i/$maxIteraciones - progreso: $completadas completadas, $pendientes pendientes"

    if ($pendientes -eq 0) {
        Log "Todas las tareas completadas. Fin de la corrida."
        break
    }

    $prompt = "Usa la skill openspec-apply-change para implementar tareas del cambio add-caja-cajeros. Revisa openspec/changes/add-caja-cajeros/tasks.md e implementa UNA sola tarea pendiente (la primera con - [ ]). Al terminar marcala como - [x]. Trabaja de forma totalmente autonoma: no hagas preguntas, no esperes confirmacion del usuario, no pareas. Si algo falla, registralo y sigue. No archives el cambio."

    $args = @("run", "--auto", "--model", $modelo)
    if ($i -gt 1) { $args += "--continue" }
    $args += $prompt

    Log "Ejecutando: opencode $($args -join ' ')"
    $salida = (& opencode @args 2>&1 | Out-String)
    $exitCode = $LASTEXITCODE

    if ($exitCode -eq 0) {
        $fallos = 0
        Log "Iteracion $i OK. Pausa de 15s..."
        Start-Sleep -Seconds 15
    } else {
        $fallos++
        $detalle = ""
        if ($salida) {
            $detalle = $salida.Substring(0, [Math]::Min(800, $salida.Length)).Trim()
        }
        Log "Iteracion $i fallo (exit $exitCode): $detalle"

        if ($fallos -ge $maxFallosSeguidos) {
            Log "Detenido tras $fallos fallos seguidos (posible rate limit o sesion rota)."
            break
        }
        Log "Reintento en 30s..."
        Start-Sleep -Seconds 30
    }
}

# Restaurar estado normal de sueño
try {
    [SleepBlocker]::SetThreadExecutionState([SleepBlocker]::ES_CONTINUOUS) | Out-Null
} catch { }

Log "=== Fin corrida nocturna ==="
