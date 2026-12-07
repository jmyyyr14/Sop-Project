# Panduan Aktivasi Backup Otomatis

## Status Scheduler

✅ **Sudah Dikonfigurasi:**
- Backup database otomatis setiap hari jam **02:00** pagi
- Cleanup backup file lama (>30 hari) setiap hari jam **03:00** pagi

## Cara Mengaktifkan di Server

### 1. Linux/Ubuntu (Cron)

Jalankan:
```bash
crontab -e
```

Tambahkan baris berikut:
```
* * * * * cd /path/to/SopProject && php artisan schedule:run >> /dev/null 2>&1
```

Ganti `/path/to/SopProject` dengan path aplikasi Anda.

### 2. Windows (Task Scheduler)

#### Metode A: Via Command Line
```cmd
schtasks /create /tn "Laravel Scheduler SOP" /tr "C:\laragon\www\SopProject\artisan schedule:run" /sc minute /ru SYSTEM
```

#### Metode B: Via GUI
1. Buka **Task Scheduler** (tekan Win+R, ketik `taskschd.msc`)
2. Klik **Create Basic Task**
3. Name: `Laravel Scheduler - SOP Builder`
4. Trigger: **Daily** → Start: **00:00** → Recur every: **1 days**
5. Action: **Start a program**
   - Program: `C:\laragon\bin\php\php-8.3.x\php.exe`
   - Arguments: `artisan schedule:run`
   - Start in: `C:\laragon\www\SopProject`
6. ✅ Checklist: **Run task every 1 minute for duration of 1 day**

## Verifikasi

Cek jadwal yang terdaftar:
```bash
php artisan schedule:list
```

Output:
```
0 2 * * * php artisan sop:backup .. Next Due: 14 jam dari sekarang
0 3 * * * Hapus backup file lebih dari 30 hari .. Next Due: 15 jam dari sekarang
```

## Testing Manual

Jalankan scheduler secara manual:
```bash
php artisan schedule:run
```

Atau langsung jalankan backup:
```bash
php artisan sop:backup
```

Cek hasil backup di:
```
storage/app/backups/
```

## Troubleshooting

### Scheduler tidak jalan di Windows
Pastikan Task Scheduler menggunakan user yang memiliki akses ke folder project.

### Permission denied di Linux
Berikan akses:
```bash
chmod -R 775 storage/app/backups
```

### Backup file tidak terhapus otomatis
Cek log Laravel:
```bash
tail -f storage/logs/laravel.log
```
