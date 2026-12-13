@props(['title'])

<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml" xmlns:epub="http://www.idpf.org/2007/ops" xml:lang="en" lang="en">
<head>
    <meta charset="UTF-8"/>
    <title>{{ $title }}</title>
    <link rel="stylesheet" type="text/css" href="css/book.css"/>
</head>
<body>
{{ $slot }}
</body>
</html>
