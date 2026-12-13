"""Generate an isolated WiX v4 MSI from self-contained test payload. Never production."""
import hashlib
import sys
import uuid
import xml.etree.ElementTree as ET
from pathlib import Path

payload = Path(sys.argv[1]).resolve()
out = Path(sys.argv[2]).resolve()
assert (payload / "WindowsProbe.exe").is_file()
ns = "http://wixtoolset.org/schemas/v4/wxs"
ET.register_namespace("", ns)
def element(parent, name, **attrs):
    return ET.SubElement(parent, "{"+ns+"}"+name, attrs)
root = ET.Element("{"+ns+"}Wix")
package = element(root, "Package", Name="Kuyumcu Session06 Probe ONLY", Manufacturer="Kuyumcu CI Fixture", Version="0.6.0", UpgradeCode="C45CC93C-0AC7-4C2B-B337-92C6FDE505C6", Scope="perMachine", InstallerVersion="500")
element(package,"MediaTemplate",EmbedCab="yes")
std = element(package,"StandardDirectory",Id="ProgramFiles64Folder")
folder = element(std,"Directory",Id="INSTALLFOLDER",Name="KuyumcuSession06Probe")
feature = element(package,"Feature",Id="Main",Title="Isolated test payload",Level="1")
dirs = {".":folder}
def token(text): return hashlib.sha256(text.encode()).hexdigest()[:32]
def directory(relative):
    key = relative.as_posix()
    if key not in dirs:
        parent = directory(relative.parent)
        dirs[key] = element(parent,"Directory",Id="D"+token(key),Name=relative.name)
    return dirs[key]
count=0
for f in sorted(payload.rglob("*")):
    if not f.is_file(): continue
    rel=f.relative_to(payload)
    key=rel.as_posix()
    comp=element(directory(rel.parent),"Component",Id="C"+token(key),Guid=str(uuid.uuid5(uuid.NAMESPACE_URL,"kuyumcu-session06/"+key)),Bitness="always64")
    element(comp,"File",Id="F"+token(key),Source=str(f),KeyPath="yes")
    element(feature,"ComponentRef",Id="C"+token(key))
    count+=1
assert count>1
ET.ElementTree(root).write(out,encoding="utf-8",xml_declaration=True)
print("Generated isolated MSI source for",count,"files")
