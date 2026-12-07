' Runs one collector cycle without opening a console window. Used by the Windows scheduled task
' "Aftermint collector" (every 15 minutes). Adjust the two paths if PHP or the project moves.
Set sh = CreateObject("WScript.Shell")
sh.Run """C:\xampp\php\php.exe"" ""E:\HACKATHON\Project1\aftermint\bin\collect.php"" --budget=540", 0, False
