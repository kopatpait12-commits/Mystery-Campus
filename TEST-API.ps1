$ErrorActionPreference = 'Stop'
$base = 'http://127.0.0.1:8000/api'
$headers = @{ 'X-Session-ID' = [guid]::NewGuid().ToString(); Accept = 'application/json' }
Invoke-RestMethod "$base/info" | ConvertTo-Json
Invoke-RestMethod "$base/missions" | ConvertTo-Json
$p = Invoke-RestMethod "$base/progress" -Headers $headers
if ($p.completed.Count -ne 0) { throw 'Progress baru tidak kosong' }
$p = Invoke-RestMethod "$base/progress" -Method Post -Headers $headers -ContentType 'application/json' -Body '{"id":1,"completed":true}'
if ($p.completed -notcontains 1) { throw 'POST progress gagal' }
$p = Invoke-RestMethod "$base/progress" -Headers $headers
if ($p.completed -notcontains 1) { throw 'GET progress tidak menyimpan hasil' }
$p = Invoke-RestMethod "$base/progress" -Method Post -Headers $headers -ContentType 'application/json' -Body '{"id":1,"completed":false}'
if ($p.completed.Count -ne 0) { throw 'Reset progress gagal' }
Invoke-RestMethod "$base/feedback" -Method Post -Headers $headers -ContentType 'application/json' -Body '{"name":"Test lokal","message":"Uji API Laravel"}'
Write-Host 'API smoke test selesai. Feedback uji tersimpan di database lokal.' -ForegroundColor Green
