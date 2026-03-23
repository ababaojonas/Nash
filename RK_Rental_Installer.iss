#define MyAppName "RK Rental"
#define MyAppVersion "1.0.0"
#define MyAppPublisher "RK Rental Team"
#define MyAppPublisherURL "https://localhost/rk_rental"
#define MyAppSupportURL "https://localhost/rk_rental"
#define MyAppUpdatesURL "https://localhost/rk_rental"
#define MyAppExeURL "http://localhost/rk_rental/login.php"
#define XamppInstallerSource "xampp-installer.exe"
; Optional: replace with your .ico file path in project root
; #define MySetupIcon "rk_rental_installer.ico"

[Setup]
AppId={{B35A6B40-0E63-4A45-A2F3-3C9F4979E190}
AppName={#MyAppName}
AppVersion={#MyAppVersion}
AppPublisher={#MyAppPublisher}
AppPublisherURL={#MyAppPublisherURL}
AppSupportURL={#MyAppSupportURL}
AppUpdatesURL={#MyAppUpdatesURL}
VersionInfoVersion={#MyAppVersion}
VersionInfoCompany={#MyAppPublisher}
VersionInfoDescription={#MyAppName} Installer
VersionInfoCopyright=Copyright (c) RK Rental Team
DefaultDirName={autopf}\RK Rental Installer
DefaultGroupName={#MyAppName}
DisableProgramGroupPage=yes
OutputDir=installer_output
OutputBaseFilename=RK_Rental_Setup
Compression=lzma
SolidCompression=yes
WizardStyle=modern
PrivilegesRequired=admin
UninstallDisplayName={#MyAppName}
SetupLogging=yes
DisableDirPage=yes
DisableReadyMemo=no
CloseApplications=no
RestartIfNeededByRun=yes
; SetupIconFile={#MySetupIcon}

[Languages]
Name: "english"; MessagesFile: "compiler:Default.isl"

[Dirs]
Name: "C:\xampp\htdocs\rk_rental"

[Files]
Source: "{#XamppInstallerSource}"; DestDir: "{tmp}"; DestName: "xampp-installer.exe"; Flags: deleteafterinstall; Check: not XamppInstalled
Source: "*"; DestDir: "C:\xampp\htdocs\rk_rental"; Flags: recursesubdirs createallsubdirs; Excludes: ".git\*,installer_output\*,xampp-installer.exe"

[Run]
Filename: "{tmp}\xampp-installer.exe"; Description: "Installing XAMPP..."; Flags: waituntilterminated; Check: not XamppInstalled
Filename: "C:\xampp\htdocs\rk_rental\post_install_setup.bat"; Description: "Configuring RK Rental..."; Flags: runhidden waituntilterminated
Filename: "{cmd}"; Parameters: "/c start {#MyAppExeURL}"; Description: "Open RK Rental"; Flags: postinstall nowait skipifsilent

[Icons]
Name: "{group}\RK Rental"; Filename: "{cmd}"; Parameters: "/c start {#MyAppExeURL}"
Name: "{commondesktop}\RK Rental"; Filename: "{cmd}"; Parameters: "/c start {#MyAppExeURL}"

[Messages]
WelcomeLabel1=Welcome to the RK Rental Setup Wizard
WelcomeLabel2=This wizard will install XAMPP, deploy RK Rental, configure the database, and prepare the app for first use.
FinishedHeadingLabel=RK Rental Setup Complete
FinishedLabelNoIcons=RK Rental has been installed successfully.

[Code]
function XamppInstalled: Boolean;
begin
  Result := FileExists('C:\xampp\apache\bin\httpd.exe') and FileExists('C:\xampp\mysql\bin\mysql.exe');
end;
