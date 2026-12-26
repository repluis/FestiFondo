{{--
    Documento HTML base de FestiFondo.

    Carga la hoja de estilos única (resources/css/app.css: paleta, base, layout y
    responsive) y el JS de Vite. Úsalo directamente en páginas SIN menú lateral
    (login, enlaces públicos); para páginas con header + sidebar usa <x-layout.app>.

    Slots:
        title  → contenido de <title> (por defecto, el nombre de la app)
        head   → <style> propios de la página, <meta> extra, etc.
        (slot) → contenido del <body>

    Los atributos (class, style, id) se aplican al <body>.

    Uso:
        <x-layout.document class="ff-app">
            <x-slot:title>Mi página — FestiFondo</x-slot:title>
            <x-slot:head><style>.algo { ... }</style></x-slot:head>
            ...
        </x-layout.document>
--}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? config('app.name', 'FestiFondo') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{ $head ?? '' }}
</head>
<body {{ $attributes }}>
{{ $slot }}
</body>
</html>
