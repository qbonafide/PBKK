```
Nama: Christina Tan
NRP: 5025241060
Kelas: PBKK D
```

Memulai project:
1. laravel new hello world

2. membuat file `hello.blade.php` di resources/views
```
<!DOCTYPE html>
<html>
<head>
    <title>Hello</title>
</head>
<body>
    <h1>Hello World!</h1>
</body>
</html>
```

3. mengganti route di `routes/web.php` menjadi:
```
Route::get('/', function () {
    return view('hello');
});
```

Hasil:
![](../week13/screenshots/image.png)