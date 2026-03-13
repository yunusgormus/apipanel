Set objShell = CreateObject("WScript.Shell")
objShell.Run """C:\laragon\bin\nodejs\node-v22\pm2.cmd"" start C:\laragon\www\apipanel\ecosystem.config.cjs", 0, False
