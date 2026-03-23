# RK Rental Installer

## Quick Start (Windows + XAMPP)
1. Open project folder.
2. Double-click `Install_RK_Rental.bat`.
3. Enter MySQL details when prompted.
4. Wait for the success message.
5. Start Apache/MySQL in XAMPP.
6. Open `http://localhost/rk_rental/login.php`.

## What it does
- Creates database (default: `rk_rental`) if missing
- Imports `rk_rental.sql`
- Updates `db_connect.php` with the credentials you entered

## Files
- `Install_RK_Rental.bat` (double-click launcher)
- `install_rk_rental.ps1` (installer logic)

## Notes
- Default XAMPP MySQL user/pass is usually `root` + empty password.
- If PowerShell policy blocks scripts, run the `.bat` file (it already uses `Bypass` for this script only).

## Build a Single EXE Installer (XAMPP + Project)
Use [RK_Rental_Installer.iss](/c:/xampp/htdocs/rk_rental/RK_Rental_Installer.iss) with Inno Setup.

1. Install Inno Setup.
2. Put the XAMPP installer file in the project root and name it:
   - `xampp-installer.exe`
3. Open `RK_Rental_Installer.iss` in Inno Setup Compiler.
4. Click **Build**.
5. Output EXE will be in:
   - `installer_output\RK_Rental_Setup.exe`

### Branding options
Edit the defines at the top of [RK_Rental_Installer.iss](/c:/xampp/htdocs/rk_rental/RK_Rental_Installer.iss):
- `MyAppName`
- `MyAppVersion`
- `MyAppPublisher`
- `MyAppPublisherURL`
- `MyAppSupportURL`
- `MyAppUpdatesURL`

Optional custom installer icon:
1. Add an `.ico` file to project root (example: `rk_rental_installer.ico`).
2. In the `.iss` file, uncomment:
   - `#define MySetupIcon "rk_rental_installer.ico"`
   - `SetupIconFile={#MySetupIcon}`

### Installer flow
- Installs XAMPP (if not yet installed)
- Copies project to `C:\xampp\htdocs\rk_rental`
- Runs [post_install_setup.bat](/c:/xampp/htdocs/rk_rental/post_install_setup.bat)
- Runs DB setup using [install_rk_rental.ps1](/c:/xampp/htdocs/rk_rental/install_rk_rental.ps1) in non-interactive mode
- Opens `http://localhost/rk_rental/login.php`
- Creates Start Menu + Desktop shortcuts for RK Rental
