param(
    [string] $TailwindCli
)

$ErrorActionPreference = 'Stop'
$tailwindArguments = @('-i', './resources/css/app.css', '-o', './public/css/tailwind.css', '--minify')
$standalone = if ($TailwindCli -and -not (Get-Command node -ErrorAction SilentlyContinue)) {
    (Resolve-Path -LiteralPath $TailwindCli).Path
}
$npx = Get-Command npx.cmd, npx -ErrorAction SilentlyContinue | Select-Object -First 1

Push-Location (Split-Path -Parent $PSScriptRoot)
try {
    if ((Get-Command node -ErrorAction SilentlyContinue) -and $npx) {
        & $npx.Source --yes tailwindcss@3.4.19 @tailwindArguments
    } elseif ($standalone) {
        & $standalone @tailwindArguments
    } else {
        throw 'Provide -TailwindCli with the path to the Tailwind 3.4.19 standalone executable.'
    }

    if ($LASTEXITCODE -ne 0) {
        throw "Tailwind exited with code $LASTEXITCODE."
    }
} finally {
    Pop-Location
}
