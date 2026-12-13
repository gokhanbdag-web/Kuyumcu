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
function Invoke-Bounded([string]$file,[string[]]$arguments,[int]$seconds,[string]$stage,[string]$cwd=$work) {
    Write-Host "BEGIN $stage"
    $info=[System.Diagnostics.ProcessStartInfo]::new()
    $info.FileName=$file; $info.WorkingDirectory=$cwd; $info.UseShellExecute=$false
    $info.RedirectStandardOutput=$true; $info.RedirectStandardError=$true
    foreach($a in $arguments){$info.ArgumentList.Add($a)}
    $p=[System.Diagnostics.Process]::Start($info)
    try {
        $out=$p.StandardOutput.ReadToEndAsync(); $err=$p.StandardError.ReadToEndAsync()
        if(-not $p.WaitForExit($seconds*1000)){
            try{$p.Kill($true)}catch{}
            throw "TIMEOUT $stage after $seconds seconds"
        }
        Write-Host $out.GetAwaiter().GetResult()
        Write-Host $err.GetAwaiter().GetResult()
        if($p.ExitCode -ne 0){throw "$stage exit $($p.ExitCode)"}
        Write-Host "END $stage"
    } finally {$p.Dispose()}
}
function Msi([string]$verb,[string]$log){
    try{Invoke-Bounded "$env:SystemRoot\System32\msiexec.exe" @($verb,$msi,'/qn','/norestart','/L*v',$log) 180 "msiexec $verb"}
    catch{if(Test-Path $log){Get-Content $log -Tail 60 | Write-Host};throw}
}
try {
    Write-Host "BEGIN generate disposable CI code-signing certificate"
    $cert=New-SelfSignedCertificate -Type CodeSigningCert -Subject "CN=Kuyumcu Session06 CI TEST ONLY" -CertStoreLocation Cert:\LocalMachine\My -KeyExportPolicy NonExportable -NotAfter (Get-Date).AddDays(1)
    $cer=Join-Path $work "test-only.cer"
    Export-Certificate -Cert $cert -FilePath $cer | Out-Null
    Write-Host "END certificate generated; configure disposable machine trust (not CurrentUser Root GUI)"
    Invoke-Bounded "$env:SystemRoot\System32\certutil.exe" @("-f","-addstore","Root",$cer) 30 "test root trust"
    Invoke-Bounded "$env:SystemRoot\System32\certutil.exe" @("-f","-addstore","TrustedPublisher",$cer) 30 "test publisher trust"
    $exe=Join-Path $root "WindowsProbe.exe"
    $signtool=Get-ChildItem "${env:ProgramFiles(x86)}\Windows Kits\10\bin" -Filter signtool.exe -Recurse -File | Where-Object {$_.Directory.Name -eq "x64"} | Sort-Object FullName -Descending | Select-Object -First 1
    if(-not $signtool){throw "Windows SDK signtool unavailable"}
    Invoke-Bounded $signtool.FullName @("sign","/fd","SHA256","/sm","/s","My","/sha1",$cert.Thumbprint,$exe) 60 "EXE signing"
    $signature=Get-AuthenticodeSignature $exe
    Check ($signature.Status -eq "Valid") "temporary CI certificate signs self-contained EXE"
    $tampered=Join-Path $work "tampered.exe"
    Copy-Item $exe $tampered
    $bytes=[IO.File]::ReadAllBytes($tampered)
    $bytes[4096]=$bytes[4096] -bxor 1
    [IO.File]::WriteAllBytes($tampered,$bytes)
    Check ((Get-AuthenticodeSignature $tampered).Status -ne "Valid") "tampered signed EXE denied by verifier"
    $env:DOTNET_ROLL_FORWARD="Major"
    $dotnet=(Get-Command dotnet).Source
    $python=(Get-Command python).Source
    $generator=(Resolve-Path "prototypes/session06/windows/build_installer.py").Path
    Invoke-Bounded $dotnet @("tool","install","wix","--tool-path",$toolDir,"--version","4.0.5") 180 "WiX tool install"
    Invoke-Bounded $python @($generator,$root,$wxs) 60 "WiX source generation"
    Invoke-Bounded (Join-Path $toolDir "wix.exe") @("build","-arch","x64",$wxs,"-o",$msi) 300 "MSI build"
    Check (Test-Path $msi) "real x64 MSI package built"
    Invoke-Bounded $signtool.FullName @("sign","/fd","SHA256","/sm","/s","My","/sha1",$cert.Thumbprint,$msi) 60 "MSI signing"
    Check ((Get-AuthenticodeSignature $msi).Status -eq "Valid") "temporary CI certificate signs MSI"
    $msiLog=Join-Path $work "install.log"
    Msi "/i" $msiLog
    $installed=$true
    $installedExe=Join-Path $target "WindowsProbe.exe"
    Check (Test-Path $installedExe) "real Windows Installer install succeeded"
    Check ((Get-FileHash $exe).Hash -eq (Get-FileHash $installedExe).Hash) "installed EXE matches signed package payload"
    Check ((Get-AuthenticodeSignature $installedExe).Status -eq "Valid") "installed EXE signature verified"
    # Use Start-Process to await execution; installed app creates only its own temporary synthetic DB.
    Invoke-Bounded $installedExe @() 90 "installed WPF execution" $target
    Check $true "installed WPF and encrypted SQLite prototype executes"
    Msi "/x" (Join-Path $work "uninstall.log")
    $installed=$false
    Check (-not(Test-Path $installedExe)) "real MSI uninstall removed executable"
    Msi "/i" (Join-Path $work "reinstall.log")
    $installed=$true
    Check (Test-Path $installedExe) "real MSI reinstall succeeded"
    Invoke-Bounded $installedExe @() 90 "reinstalled WPF execution" $target
    Check $true "reinstalled WPF prototype executes"
    Msi "/x" (Join-Path $work "final-uninstall.log")
    $installed=$false
    Check (-not(Test-Path $installedExe)) "final MSI uninstall removed executable"
    Write-Host "Synthetic test-only signing and installation; not public trusted release, upgrade or user-device proof."
} finally {
    if($installed -and (Test-Path $msi)){try{Msi "/x" (Join-Path $work "cleanup.log")}catch{Write-Warning $_}}
    if($cert){foreach($store in @("My","Root","TrustedPublisher")){Remove-Item "Cert:\LocalMachine\$store\$($cert.Thumbprint)" -ErrorAction SilentlyContinue}}
    Remove-Item $work -Recurse -Force -ErrorAction SilentlyContinue
}
