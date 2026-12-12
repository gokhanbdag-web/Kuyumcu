param([string]$PublishDir = "probe-output")
$ErrorActionPreference = "Stop"
$root = (Resolve-Path $PublishDir).Path
$work = Join-Path $env:RUNNER_TEMP ("k06-installer-" + [guid]::NewGuid())
New-Item -ItemType Directory -Path $work | Out-Null
$toolDir = Join-Path $work "tools"
$msi = Join-Path $work "KuyumcuSession06Probe.msi"
$wxs = Join-Path $work "probe.wxs"
$target = Join-Path $env:ProgramFiles "KuyumcuSession06Probe"
if(Test-Path $target){throw "Isolated target already exists"}
$cert = $null
$installed = $false
function Check($value,[string]$label) {if(-not $value){throw $label}; Write-Host "PASS $label"}
function Msi([string]$verb,[string]$log){
    $p=Start-Process -FilePath "$env:SystemRoot\System32\msiexec.exe" -ArgumentList "$verb `"$msi`" /qn /norestart /L*v `"$log`"" -Wait -PassThru
    if($p.ExitCode -ne 0){ if(Test-Path $log){Get-Content $log -Tail 45 | Write-Host}; throw "msiexec exit $($p.ExitCode)" }
}
try {
    $cert=New-SelfSignedCertificate -Type CodeSigningCert -Subject "CN=Kuyumcu Session06 CI TEST ONLY" -CertStoreLocation Cert:\CurrentUser\My -KeyExportPolicy NonExportable -NotAfter (Get-Date).AddDays(1)
    $cer=Join-Path $work "test-only.cer"
    Export-Certificate -Cert $cert -FilePath $cer | Out-Null
    Import-Certificate -FilePath $cer -CertStoreLocation Cert:\CurrentUser\Root | Out-Null
    Import-Certificate -FilePath $cer -CertStoreLocation Cert:\CurrentUser\TrustedPublisher | Out-Null
    $exe=Join-Path $root "WindowsProbe.exe"
    $signature=Set-AuthenticodeSignature -FilePath $exe -Certificate $cert -HashAlgorithm SHA256
    Check ($signature.Status -eq "Valid") "temporary CI certificate signs self-contained EXE"
    $tampered=Join-Path $work "tampered.exe"
    Copy-Item $exe $tampered
    $bytes=[IO.File]::ReadAllBytes($tampered)
    $bytes[4096]=$bytes[4096] -bxor 1
    [IO.File]::WriteAllBytes($tampered,$bytes)
    Check ((Get-AuthenticodeSignature $tampered).Status -ne "Valid") "tampered signed EXE denied by verifier"
    $env:DOTNET_ROLL_FORWARD="Major"
    & dotnet tool install wix --tool-path $toolDir --version 4.0.5
    if($LASTEXITCODE -ne 0){throw "WiX tool install failed"}
    & python prototypes/session06/windows/build_installer.py $root $wxs
    if($LASTEXITCODE -ne 0){throw "WiX source generation failed"}
    & (Join-Path $toolDir "wix.exe") build -arch x64 $wxs -o $msi
    if($LASTEXITCODE -ne 0){throw "MSI build failed"}
    Check (Test-Path $msi) "real x64 MSI package built"
    $signtool=Get-ChildItem "${env:ProgramFiles(x86)}\Windows Kits\10\bin" -Filter signtool.exe -Recurse -File | Where-Object {$_.Directory.Name -eq "x64"} | Sort-Object FullName -Descending | Select-Object -First 1
    if(-not $signtool){throw "Windows SDK signtool unavailable"}
    & $signtool.FullName sign /fd SHA256 /sha1 $cert.Thumbprint $msi
    if($LASTEXITCODE -ne 0){throw "MSI signing failed"}
    Check ((Get-AuthenticodeSignature $msi).Status -eq "Valid") "temporary CI certificate signs MSI"
    $msiLog=Join-Path $work "install.log"
    Msi "/i" $msiLog
    $installed=$true
    $installedExe=Join-Path $target "WindowsProbe.exe"
    Check (Test-Path $installedExe) "real Windows Installer install succeeded"
    Check ((Get-FileHash $exe).Hash -eq (Get-FileHash $installedExe).Hash) "installed EXE matches signed package payload"
    Check ((Get-AuthenticodeSignature $installedExe).Status -eq "Valid") "installed EXE signature verified"
    # Use Start-Process to await execution; installed app creates only its own temporary synthetic DB.
    $run=Start-Process -FilePath $installedExe -WorkingDirectory $target -Wait -PassThru -NoNewWindow
    Check ($run.ExitCode -eq 0) "installed WPF and encrypted SQLite prototype executes"
    Msi "/x" (Join-Path $work "uninstall.log")
    $installed=$false
    Check (-not(Test-Path $installedExe)) "real MSI uninstall removed executable"
    Msi "/i" (Join-Path $work "reinstall.log")
    $installed=$true
    Check (Test-Path $installedExe) "real MSI reinstall succeeded"
    Msi "/x" (Join-Path $work "final-uninstall.log")
    $installed=$false
    Check (-not(Test-Path $installedExe)) "final MSI uninstall removed executable"
    Write-Host "Synthetic test-only signing and installation; not public trusted release, upgrade or user-device proof."
} finally {
    if($installed -and (Test-Path $msi)){try{Msi "/x" (Join-Path $work "cleanup.log")}catch{Write-Warning $_}}
    if($cert){foreach($store in @("My","Root","TrustedPublisher")){Remove-Item "Cert:\CurrentUser\$store\$($cert.Thumbprint)" -ErrorAction SilentlyContinue}}
    Remove-Item $work -Recurse -Force -ErrorAction SilentlyContinue
}
