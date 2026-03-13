Do While True 
    CreateObject("WScript.Shell").Run "C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe C:\laragon\www\apipanel\artisan schedule:run", 0, True 
    WScript.Sleep 60000 
Loop 
