<!DOCTYPE html>
<html lang="es">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    {{-- Portada: hasta que el fondo 3D (o su respaldo) esté decidido no se pinta la cabecera ni el contenido de siempre; evita ver "la versión anterior" un instante. --}}
    <script>if(location.pathname==='/'){document.documentElement.classList.add('portada-cargando');setTimeout(function(){document.documentElement.classList.remove('portada-cargando')},15000)}</script>
    <style>html.portada-cargando,html.portada-cargando body{background:#efe0bd!important}html.portada-cargando .header-navbar,html.portada-cargando #app,html.portada-cargando .footer{visibility:hidden}html.portada-cargando .pace,html.portada-cargando .bp-saltar{display:none}</style>
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description"
        content="Stack admin is super flexible, powerful, clean &amp; modern responsive bootstrap 4 admin template with unlimited possibilities.">
    <meta name="keywords"
        content="admin template, stack admin template, dashboard template, flat admin template, responsive admin template, web app">
    <meta name="author" content="PIXINVENT">
    <title>Inicio - BiblioPED</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="asset-base" content="{{ asset('') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('/img/isotipo.png') }}">
    @if (config('app.pwa'))
        <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
        <meta name="theme-color" content="#009c9f">
        <meta name="pwa" content="{{ asset('sw.js') }}">
    @endif

    @php $tema = json_decode((string) @file_get_contents(public_path('tema/manifest.json')), true) ?: []; @endphp
    <!-- CSS del tema empaquetado por scripts/empaquetar-tema.mjs (el orden original está en ese script) -->
    <link rel="stylesheet" type="text/css" href="{{ asset('tema/'.($tema['css'] ?? 'tema.css')) }}">
    <!-- BEGIN: Vendor CSS-->
    <!-- END: Vendor CSS-->

    <!-- BEGIN: Theme CSS-->
    <!-- END: Theme CSS-->

    <!-- BEGIN: Page CSS-->
    <!-- END: Page CSS-->

    <!-- BEGIN: Custom CSS-->













    <style>
        body {
            overflow-x: hidden
        }

        .img_avatar_sel {
            height: 84px;
            cursor: pointer;
        }

        .col-3 {
            text-align: center;
            padding: 5px
        }

        .colavatar {
            text-align: center;
            padding: 5px;
        }

        thead {
            background-color: #16d39a94;
        }

        body::before {
            position: absolute;
            width: 0;
            height: 0;
            overflow: hidden;
            z-index: -1;
            content: url("/img/fondo_inicio.png");
        }

        .breadcrumb-item {
            font-weight: 700
        }

        /* scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }


        ::-webkit-scrollbar-thumb {
            border-radius: 200px !important;
            background: #a6a3b6 !important;
            border: none !important;
            border-left: 0 !important;
            border-right: 0 !important;
        }

        ::-webkit-scrollbar-track {
            background-color: rgba(255, 255, 255, 0);
            border-radius: 100px;
        }

        .btn-warning {
            border-color: #fc4f00 !important;
            background-color: #fc4f00 !important;
            color: #FFFFFF;
        }

        .tooltip {
            background-color: transparent !important; 
            color: white;
            padding: 5px;
            border-radius: 4px;
        }

        .badge_sug {
            cursor: pointer ;
            color: black; 
            font-size: 15px; 
            margin: 10px; 
            font-weight: bold;
        }

        .badge_sug:hover {
           background-color: #009199;
           color: #FFFFFF
        }

        .btn-warning-2{
            border-color: #f2c701 !important;
            background-color: #f2c701 !important;
            color: #1b2942 !important;
        }

        .btn-warning-2:hover {
            border-color: #f0d664 !important;
            background-color: #f0d664 !important;
            color: #1b2942 !important;
        }

        #toast-container > div {
            opacity:1;
        }

        .btn-warning2 {
            border-color: #f2c701 !important;
            background-color: #f2c701 !important;
            color: #1b2942 !important;
        }

        .btn-warning2:hover {
            border-color: #f0d664 !important;
            background-color: #f0d664 !important;
            color: #1b2942 !important;
        }
    </style>
    {{-- Estilo Explora: el CSS y las fuentes van en el head para que la primera imagen ya salga con el estilo final (sin salto al arrancar el JS). --}}
    {{-- Fuentes Explora: se declaran aquí (origen de la página) y no en el CSS, que con `npm run dev` se sirve desde el puerto de Vite y no encuentra /fonts. --}}
    <style>
        @font-face { font-family: "Fredoka"; font-style: normal; font-weight: 300 700; font-display: swap; src: url("{{ asset('fonts/ev/fredoka-latin-wght-normal.woff2') }}") format("woff2"); }
        @font-face { font-family: "Nunito"; font-style: normal; font-weight: 200 1000; font-display: swap; src: url("{{ asset('fonts/ev/nunito-latin-wght-normal.woff2') }}") format("woff2"); }
    </style>
    <link rel="preload" as="font" type="font/woff2" crossorigin href="{{ asset('fonts/ev/fredoka-latin-wght-normal.woff2') }}">
    <link rel="preload" as="font" type="font/woff2" crossorigin href="{{ asset('fonts/ev/nunito-latin-wght-normal.woff2') }}">
    {{-- Con `npm run dev` Vite inyecta el CSS desde JS y se vería un instante el estilo anterior: en desarrollo se enlazan además como hojas (en producción ya van en el manifiesto de app.js, sin duplicar). --}}
    @php
        $entradas = ['resources/js/app.js'];
        if (app(\Illuminate\Foundation\Vite::class)->isRunningHot()) {
            foreach (['tokens', 'explora-tokens', 'explora-cabecera', 'explora-base', 'explora-visor', 'explora-admin', 'explora-modales'] as $css) {
                $entradas[] = "resources/css/{$css}.css";
            }
        }
    @endphp
    @vite($entradas)
</head>

<body class="vertical-layout vertical-menu 2-columns menu-expanded fixed-navbar" data-open="click"
    data-menu="vertical-menu" data-col="content-left-sidebar"data-col="2-columns"
    style="background-color: #f5f7fa; overflow-y: auto">
    {{-- Misma lista que resources/js/shell/estilo.js (lo vigila tests/JS/estilo.test.mjs): la clase llega antes del primer pintado. --}}
    <script>(function(){var p=location.pathname,A=['/admin','/dashboard','/sitioProhibido','/estadisticas-uso','/lista-contenido','/agregar-contenido','/editar-contenido','/modulo-3d','/foros-profesor'];if(p==='/')return;document.body.classList.add(A.some(function(x){return p===x||p.indexOf(x+'/')===0})?'ev-admin':'ev')})()</script>
    <a class="bp-saltar" href="#app">Saltar al contenido</a>
    <!-- BEGIN: Header-->
    <nav
        class="header-navbar navbar-expand-md navbar navbar-with-menu fixed-top navbar-dark navbar-border navbar-brand-center">
        <div class="navbar-wrapper">
            <div class="navbar-header menu_mobil" style="display: none;">
                <ul class="nav navbar-nav flex-row">
                    <li style="position: relative; top: 11px; left: 20px;" class="nav-item mobile-menu d-md-none mr-auto">
                        <a class="nav-link nav-menu-main menu-toggle hidden-xs" href="#">
                            <i onclick="window.history.back()" style="font-size: 28px" class="fas fa-arrow-left"></i>
                        </a>
                    </li>
                    @if (Session::has('logueado'))
                        <li class="dropdown dropdown-user nav-item" style="position: fixed; right: 68px; top: 9px; text-align: right;">
                            <a class="dropdown-toggle nav-link dropdown-user-link" href="#"
                                data-toggle="dropdown">
                                @if (Session::has('logueado'))
                                    <div class="avatar avatar-online">
                                        <img src="{{ asset(session('imagen')) }}" alt="avatar">
                                    </div>
                                    <div class="dropdown-menu dropdown-menu-right">
                                        <span style="color: rgb(78, 78, 78); padding-left: 20px; font-weight: bold;" class="user-name">{{ session('nombre') }}</span>
                                        <hr>
                                        @if (session('tipo_registro') == 'administrador')
                                            <a class="dropdown-item" href="/dashboard">
                                                <i class="fas fa-chalkboard-teacher"></i>
                                                Dashboard
                                            </a>
                                        <hr>
                                        @endif
                                        <a class="dropdown-item" href="/historial">
                                            <i class="fas fa-search"></i>
                                            Mis Busquedas
                                        </a>
                                        <a class="dropdown-item" href="/mis-favoritos">
                                            <i class="feather icon-star"></i>
                                            Mis Favoritos
                                        </a>
                                        <a class="dropdown-item" href="/mi-perfil">
                                            <i class="far fa-user"></i>
                                            Mi Perfil
                                        </a>

                                        @if (session('tipo_registro') == 'docente')
                                            <hr>
                                            <a class="dropdown-item" href="/apuntes">
                                                <i class="fas fa-edit"></i>
                                                Mis Apuntes
                                            </a>
                                            <a class="dropdown-item" href="/lista-contenido">
                                                <i class="fas fa-book"></i>
                                                Gestión de Contenido
                                            </a>
                                            <a class="dropdown-item" href="/recomendaciones-docente">
                                                <i class="far fa-share-square"></i>
                                                Recomendaciones
                                            </a>
                                            <a class="dropdown-item" href="/foros-profesor">
                                                <i class="far fa-comments"></i>
                                                Foros
                                            </a>
                                            <a class="dropdown-item" href="/estadisticas-uso">
                                                <i class="fas fa-chart-bar"></i>
                                                Estadísticas de uso
                                            </a>
                                        @endif
                                        @if (session('tipo_registro') == 'estudiante')
                                            <hr>
                                            <a class="dropdown-item" href="/apuntes">
                                                <i class="fas fa-edit"></i>
                                                Mis Apuntes
                                            </a>
                                            <a class="dropdown-item" href="/recomendaciones-estudiante">
                                                <i class="far fa-share-square"></i>
                                                Recomendaciones
                                            </a>
                                            <a class="dropdown-item" href="/foros">
                                                <i class="far fa-comments"></i>
                                                Foros
                                            </a>
                                        @endif
                                    </div>
                                @endif
                            </a>   
                        </li>
                    @endif
                </ul>
            </div>
            <div class="navbar-container container center-layout" style="max-width: 100%;">
                <div class="collapse navbar-collapse" id="navbar-mobile">
                    <div class="nav navbar-nav mr-auto float-left">
                        <a href="/" class="bp-logo-compacto"><img class="brand-logo" alt="BiblioPED, inicio"
                                src="{{ asset('img/letras.png') }}" height="40"></a>
                    </div>
                    <ul class="nav navbar-nav float-right">
                        <!--
                        <li class="nav-item" style="display: flex; justify-content: center; align-items: center; margin-right: 20px">
                            <a target="_blank" style="padding: 0.6rem 0.8rem 0.6rem 0.9rem" class="nav-link nav-link-label btn btn-warning2" href="{{ $url_juegos }}">
                                <i class="fas fa-gamepad"></i> Juegos
                            </a>
                        </li>
                        -->
                        <li class="dropdown dropdown-user nav-item btn btn-warning" style="display: flex;justify-content: center;align-items: center;margin-right: 14px;padding: 0px;height: 37px;margin-top: 9px;">
                            <a class="dropdown-toggle nav-link dropdown-user-link" href="#"
                                data-toggle="dropdown">
                                Accesos directos
                            </a>
                            <div style="width: 250px; padding-left: 10px; padding-right: 10px;" class="dropdown-menu dropdown-menu-right">
                                    <a style="margin-bottom: 10px; padding: 14px" data-toggle="modal" data-target="#modal_diccionario"
                                    style="padding: 0.6rem 0.8rem 0.6rem 0.9rem"
                                    class="nav-link nav-link-label btn btn-warning" href="/mi-comunidad"><i
                                        class="fas fa-book"></i> Diccionario</a>

                                    <a style="margin-bottom: 10px; padding: 14px" href="/banco-mentefactos" style="padding: 0.6rem 0.8rem 0.6rem 0.9rem"
                                    class="nav-link nav-link-label btn btn-warning-2" href="/mi-comunidad"><i
                                        class="fas fa-image"></i> Banco de mentefactos</a>

                                    <a style="padding: 14px" class="nav-link nav-link-label btn btn-primary " href="/manuales">
                                        <i class="fas fa-file-pdf"></i> Manual de uso
                                    </a>
                                    <!--
                                    <a style="padding: 14px; margin-top: 10px;" class="nav-link nav-link-label btn btn-success " href="/modulo-3d">
                                        <i class="fas fa-file-pdf"></i> Módulo 3D
                                    </a>
                                    -->
                                </div>
                        </li>
        
                        @if (Session::has('logueado'))
                            <li class="nav-item" style="display: flex; justify-content: center; align-items: center;">
                                <a style="padding: 0.6rem 0.8rem 0.6rem 0.9rem" class="nav-link nav-link-label btn btn-primary" href="/mi-comunidad">
                                    <i class="fas fa-school"></i> Mi Comunidad
                                </a>
                            </li>
                            <li class="dropdown dropdown-user nav-item">
                                <a class="dropdown-toggle nav-link dropdown-user-link" href="#"
                                    data-toggle="dropdown">
                                    @if (Session::has('logueado'))
                                        <div class="avatar avatar-online">
                                            <img src="{{ asset(session('imagen')) }}" alt="avatar">
                                            <i></i>
                                        </div>
                                        <span class="user-name">{{ session('nombre') }}</span>
                                        <div class="dropdown-menu dropdown-menu-right">
                                            @if (session('tipo_registro') == 'administrador')
                                                <a class="dropdown-item" href="/dashboard">
                                                    <i class="fas fa-chalkboard-teacher"></i>
                                                    Dashboard
                                                </a>
                                                <hr>
                                            @endif
                                            <a class="dropdown-item" href="/historial">
                                                <i class="fas fa-search"></i>
                                                Mis Busquedas
                                            </a>
                                            <a class="dropdown-item" href="/mis-favoritos">
                                                <i class="feather icon-star"></i>
                                                Mis Favoritos
                                            </a>
                                            <a class="dropdown-item" href="/mi-perfil">
                                                <i class="far fa-user"></i>
                                                Mi Perfil
                                            </a>

                                            @if (session('tipo_registro') == 'docente')
                                                <hr>
                                                <a class="dropdown-item" href="/apuntes">
                                                    <i class="fas fa-edit"></i>
                                                    Mis Apuntes
                                                </a>
                                                <a class="dropdown-item" href="/lista-contenido">
                                                    <i class="fas fa-book"></i>
                                                    Gestión de Contenido
                                                </a>
                                                <a class="dropdown-item" href="/recomendaciones-docente">
                                                    <i class="far fa-share-square"></i>
                                                    Recomendaciones
                                                </a>
                                                <a class="dropdown-item" href="/foros-profesor">
                                                    <i class="far fa-comments"></i>
                                                    Foros
                                                </a>
                                                <a class="dropdown-item" href="/estadisticas-uso">
                                                    <i class="fas fa-chart-bar"></i>
                                                    Estadísticas de uso
                                                </a>
                                            @endif
                                            @if (session('tipo_registro') == 'estudiante')
                                                <hr>
                                                <a class="dropdown-item" href="/apuntes">
                                                    <i class="fas fa-edit"></i>
                                                    Mis Apuntes
                                                </a>
                                                <a class="dropdown-item" href="/recomendaciones-estudiante">
                                                    <i class="far fa-share-square"></i>
                                                    Recomendaciones
                                                </a>
                                                <a class="dropdown-item" href="/foros">
                                                    <i class="far fa-comments"></i>
                                                    Foros
                                                </a>
                                            @endif
                                            <div class="dropdown-divider"></div>
                                            <a style="color: red; font-weight: bold" class="dropdown-item" type="button" id="btnCerrarSesion" href="#">
                                                <i style="color: red; font-weight: bold" class="feather icon-power"></i>
                                                Cerrar Sesión
                                            </a>
                                        </div>
                                    @endif
                                </a>   
                            </li>
                        @else
                            <li class="nav-item" style="display: flex; justify-content: center; align-items: center; margin-right: 20px">
                                <a data-toggle="modal" data-target="#modalLoginForm" style="padding: 0.6rem 0.8rem 0.6rem 0.9rem" class="nav-link nav-link-label btn btn-primary " href="/mi-comunidad">
                                    <i class="fas fa-sign-in-alt"></i> Ingresar
                                </a>
                            </li>
                        @endif 
                        @if (Session::has('logueado'))
                            <li class="dropdown dropdown-notification nav-item"><a class="nav-link nav-link-label"
                                    href="#" data-toggle="dropdown"><i
                                        class="ficon feather icon-bell"></i><span
                                        class="badge badge-pill badge-danger badge-up"
                                        id="numero_notificaciones">0</span></a>
                                <ul class="dropdown-menu dropdown-menu-media dropdown-menu-right">
                                    <li class="dropdown-menu-header">
                                        <h6 class="dropdown-header m-0"><span
                                                class="grey darken-2">Notificaciones</span></h6>
                                    </li>
                                    <li class="scrollable-container media-list" id="lista_notificaciones">

                                    </li>
                                    <li class="dropdown-menu-footer"><a class="dropdown-item text-muted text-center"
                                            href="javascript:void(0)">Leer todas las notificaciones</a></li>
                                </ul>
                            </li>
                        @endif    
                        <li class="nav-item d-none d-md-block"><a class="nav-link nav-link-expand" href="#" aria-label="Pantalla completa">
                            <i class="ficon feather icon-maximize"></i></a>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="navbar-container">
                <div class="collapse navbar-toggleable-sm justify-content-end" id="navbar-mobile">
                    <ul class="nav navbar-nav">
                        <li class="nav-item"><a class="nav-link mr-2 nav-link-label" href="index.html"><i
                                    class="ficon feather icon-arrow-left"></i></a></li>
                        <li class="dropdown nav-item"><a class="nav-link mr-2 nav-link-label" href="#"
                                data-toggle="dropdown"><i class="ficon feather icon-settings"></i></a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <div class="modal fade" id="modalLoginForm" tabindex="-1" role="dialog" aria-labelledby="myModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document" style="margin-top: 1%;">
            <div class="modal-content">
                <div class="modal-body">
                    <section class="row flexbox-container">
                        <div class="col-12 d-flex align-items-center justify-content-center">
                            <div class="col-lg-12 col-md-8 col-10  p-0">
                                <div class="card border-grey border-lighten-3 px-1 py-1 m-0" style="box-shadow: none">
                                    <div class="card-header border-0">
                                        <div class="card-title text-center">
                                            <img src="{{ asset('img/logo_1.png') }}" style="height: 90px;"
                                                alt="branding logo">
                                        </div>
                                    </div>
                                    <div class="card-content">
                                        <div class="card-body" style="padding: 0.5rem !important;">
                                            <div class="form-container">
                                                <div class="slide-controls">
                                                    <input type="radio" class="radio_login" name="slide" id="login" checked="">
                                                    <input type="radio" class="radio_login" name="slide" id="signup">
                                                    <label for="login" class="slide login">Inicia sesión</label>
                                                    <label for="signup" class="slide signup">Registrate</label>
                                                    <div class="slider-tab"></div>
                                                </div>
                                                <div class="form-inner">
                                                    <form action="#" class="login" id="miFormulario" method="POST" validate>
                                                        @csrf
                                                        <p style="font-size: 1.2rem !important;" class="card-subtitle line-on-side text-muted text-center mx-2 my-1">
                                                            <span>Ingrese los siguientes datos</span>
                                                        </p>
                                                        <br>
                                                        <fieldset class="form-group position-relative has-icon-left field">
                                                            <input type="text" class="form-control" name="correo"
                                                                placeholder="Ingrese su usuario" required>
                                                            <div style="top: 9px !important;" class="form-control-position">
                                                                <i class="feather icon-user"></i>
                                                            </div>
                                                        </fieldset>
                                                        <fieldset class="form-group position-relative has-icon-left field">
                                                            <input type="password" class="form-control" name="password"
                                                                placeholder="Ingrese su contraseña" required>
                                                            <div style="top: 9px !important;" class="form-control-position">
                                                                <i class="fa fa-key"></i>
                                                            </div>
                                                        </fieldset>
                                                        <div class="form-group row">
                                                            <div class="col-sm-6 col-12 text-center text-sm-left pr-0">
                                                                <fieldset>
                                                                    <input type="checkbox" id="remember-me"
                                                                        class="chk-remember">
                                                                    <label for="remember-me"> Recordar contraseña</label>
                                                                </fieldset>
                                                            </div>
                                                            <div class="col-sm-6 col-12 float-sm-left text-center text-sm-right">
                                                                <a href="recover-password.html" class="card-link">Has olvidado tu contraseña?</a></div>
                                                            </div>
                                                            <br>
                                                            <div class="card-body"
                                                                style="display: flex; padding: 0.5rem; justify-content: space-between;">
                                                                <button style="width: 48%" id="btnLogin"
                                                                    class="btn btn-outline-success btn-block"><i
                                                                        class="feather icon-user"></i> Iniciar Sesión</button>
                                                                <button data-dismiss="modal"
                                                                    style="width: 48%; margin: 0"
                                                                    class="btn btn-outline-danger btn-block"><i
                                                                        class="feather icon-x"></i> Cancelar</button>
                                                            </div>
                                                    </form>
                                                    <form class="form-horizontal singup" id="miFormulario2" method="POST" validate>
                                                        <p style="font-size: 1.2rem !important;" class="card-subtitle line-on-side text-muted text-center mx-2 my-1">
                                                            <span>Ingrese los siguientes datos</span>
                                                        </p>
                                                        <br>
                                                        @csrf
                                                        <div class="row">
                                                            <div class="col-6">
                                                                <fieldset class="form-group position-relative has-icon-left field">
                                                                    <input type="text" class="form-control" name="nombre"
                                                                        placeholder="Ingrese su nombre" required>
                                                                    <div style="top: 8px !important;" class="form-control-position">
                                                                        <i class="feather icon-user"></i>
                                                                    </div>
                                                                </fieldset>
                                                            </div>
                                                            <div class="col-5">
                                                                <fieldset class="form-group position-relative has-icon-left field">
                                                                    <select name="sexo" class="form-control" aria-label="Sexo">
                                                                        <option value="">Seleccione su sexo</option>
                                                                        <option value="Masculino">Masculino</option>
                                                                        <option value="Femenino">Femenino</option>
                                                                    </select>
                                                                    <div style="top: 8px !important;" class="form-control-position">
                                                                        <i class="fas fa-user"></i>
                                                                    </div>
                                                                </fieldset>
                                                            </div>
                                                            <div class="col-1" style="padding-left: 7px; padding-top: 15px;" >
                                                                <div class="avatar">
                                                                    <img style="width: 155%; max-width: 154%;"
                                                                        data-toggle="modal" data-target="#modal_avatar"
                                                                        id="imagen_avatar"
                                                                        src="{{ asset('avatars/default.png') }}"
                                                                        alt="avatar">
                                                                    <i></i>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="row">
                                                            <div class="col-4">
                                                                <fieldset class="form-group position-relative has-icon-left field">
                                                                    <select name="grado" class="form-control" aria-label="Grado">
                                                                        <option value="">Seleccione su grado</option>
                                                                        <option value="1">1º</option>
                                                                        <option value="2">2º</option>
                                                                        <option value="3">3º</option>
                                                                        <option value="4">4º</option>
                                                                        <option value="5">5º</option>
                                                                        <option value="6">6º</option>
                                                                        <option value="7">7º</option>
                                                                        <option value="8">8º</option>
                                                                        <option value="9">9º</option>
                                                                        <option value="10">10º</option>
                                                                        <option value="11">11º</option>
                                                                    </select>
                                                                    <div class="form-control-position">
                                                                        <i class="fas fa-graduation-cap"></i>
                                                                    </div>
                                                                </fieldset>
                                                            </div>
                                                            <div class="col-4">
                                                                <fieldset class="form-group position-relative has-icon-left field">
                                                                    <select name="grupo" class="form-control" aria-label="Grupo">
                                                                        <option value="">Seleccione su grupo</option>
                                                                        <option value="Grupo 1">Grupo 1</option>
                                                                        <option value="Grupo 2">Grupo 2</option>
                                                                        <option value="Grupo 3">Grupo 3</option>
                                                                        <option value="Grupo 4">Grupo 4</option>
                                                                        <option value="Grupo 5">Grupo 5</option>
                                                                        <option value="Grupo 6">Grupo 6</option>
                                                                        <option value="Grupo 7">Grupo 7</option>
                                                                        <option value="Grupo 8">Grupo 8</option>
                                                                        <option value="Grupo 9">Grupo 9</option>
                                                                        <option value="Grupo 10">Grupo 10</option>
                                                                    </select>
                                                                    <div style="top: 8px !important;" class="form-control-position">
                                                                        <i class="fas fa-users"></i>
                                                                    </div>
                                                                </fieldset>
                                                            </div>
                                                            <div class="col-4">
                                                                <fieldset class="form-group position-relative has-icon-left field">
                                                                    <select name="jornada" class="form-control" aria-label="Jornada">
                                                                        <option value="">Jornada</option>
                                                                        <option value="Mañana">Mañana</option>
                                                                        <option value="Tarde">Tarde</option>
                                                                        <option value="Continua">Continua</option>
                                                                    </select>
                                                                    <div style="top: 8px !important;" class="form-control-position">
                                                                        <i class="fas fa-sun"></i>
                                                                    </div>
                                                                </fieldset>
        
                                                                <input type="hidden" name="tipo_registro"
                                                                    value="estudiante">
                                                            </div>
                                                        </div>
                                                        <div class="row">
                                                            <div class="col-6">
                                                                <fieldset class="form-group position-relative has-icon-left field">
                                                                    <input type="text" class="form-control" name="correo" placeholder="Ingrese un usuario" required>
                                                                    <div style="top: 8px !important;" class="form-control-position">
                                                                        <i class="feather icon-user"></i>
                                                                    </div>
                                                                </fieldset>
                                                            </div>
                                                            <div class="col-6">
                                                                <fieldset class="form-group position-relative has-icon-left field">
                                                                    <input type="password" class="form-control" name="password" placeholder="Ingrese su contraseña" required>
                                                                    <div style="top: 8px !important;" class="form-control-position">
                                                                        <i class="fa fa-key"></i>
                                                                    </div>
                                                                </fieldset>
                                                            </div>
                                                        </div>
                                                        <br>
                                                        <div class="card-body" style="display: flex; padding: 0.5rem; justify-content: space-between;">
                                                            <button style="width: 48%" id="btnRegistrar" class="btn btn-outline-success btn-block">
                                                                <i class="feather icon-user"></i> Registrate
                                                            </button>
                                                            <button data-dismiss="modal" style="width: 48%; margin: 0" class="btn btn-outline-danger btn-block">
                                                                <i class="feather icon-x"></i> Cancelar
                                                            </button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </div>


    <div class="modal fade text-left" id="modal_avatar" tabindex="-1" role="dialog"
        aria-labelledby="myModalLabel17" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document" style="max-width: 820px;">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title" id="myModalLabel17">Selecciona tu avatar favorito</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <ul class="nav nav-tabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" id="base-tab1" data-toggle="tab" aria-controls="tab1"
                                href="#tab1" role="tab" aria-selected="true">Primaria</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="base-tab2" data-toggle="tab" aria-controls="tab2"
                                href="#tab2" role="tab" aria-selected="false">Secundaria</a>
                        </li>
                    </ul>
                    <div class="tab-content px-1 pt-1">
                        <div class="tab-pane active" id="tab1" role="tabpanel" aria-labelledby="base-tab1">
                            <div class="row">
                                <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar" onclick="asignarURL('avatars/1.png')"
                                        src="{{ asset('avatars/1.png') }}" alt="1.png"></div>
                                <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar" onclick="asignarURL('avatars/2.png')"
                                        src="{{ asset('avatars/2.png') }}" alt="1.png"></div>
                                <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar" onclick="asignarURL('avatars/3.png')"
                                        src="{{ asset('avatars/3.png') }}" alt="1.png"></div>
                                <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar" onclick="asignarURL('avatars/4.png')"
                                        src="{{ asset('avatars/4.png') }}" alt="1.png"></div>
                            </div>
                            <div class="row">
                                <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar" onclick="asignarURL('avatars/5.png')"
                                        src="{{ asset('avatars/5.png') }}" alt="1.png"></div>
                                <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar" onclick="asignarURL('avatars/6.png')"
                                        src="{{ asset('avatars/6.png') }}" alt="1.png"></div>
                                <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar" onclick="asignarURL('avatars/7.png')"
                                        src="{{ asset('avatars/7.png') }}" alt="1.png"></div>
                                <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar" onclick="asignarURL('avatars/8.png')"
                                        src="{{ asset('avatars/8.png') }}" alt="1.png"></div>
                            </div>
                            <div class="row">
                                <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar" onclick="asignarURL('avatars/9.png')"
                                        src="{{ asset('avatars/9.png') }}" alt="1.png"></div>
                                <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar"
                                        onclick="asignarURL('avatars/10.png')" src="{{ asset('avatars/10.png') }}"
                                        alt="1.png"></div>
                                <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar"
                                        onclick="asignarURL('avatars/11.png')" src="{{ asset('avatars/11.png') }}"
                                        alt="1.png"></div>
                                <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar"
                                        onclick="asignarURL('avatars/12.png')" src="{{ asset('avatars/12.png') }}"
                                        alt="1.png"></div>
                            </div>
                            <div class="row">
                                <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar"
                                        onclick="asignarURL('avatars/13.png')" src="{{ asset('avatars/13.png') }}"
                                        alt="1.png"></div>
                                <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar"
                                        onclick="asignarURL('avatars/14.png')" src="{{ asset('avatars/14.png') }}"
                                        alt="1.png"></div>
                                <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar"
                                        onclick="asignarURL('avatars/15.png')" src="{{ asset('avatars/15.png') }}"
                                        alt="1.png"></div>
                                <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar"
                                        onclick="asignarURL('avatars/16.png')" src="{{ asset('avatars/16.png') }}"
                                        alt="1.png"></div>
                            </div>
                            <div class="row">
                                <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar"
                                        onclick="asignarURL('avatars/17.png')" src="{{ asset('avatars/17.png') }}"
                                        alt="1.png"></div>
                                <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar"
                                        onclick="asignarURL('avatars/18.png')" src="{{ asset('avatars/18.png') }}"
                                        alt="1.png"></div>
                                <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar"
                                        onclick="asignarURL('avatars/19.png')" src="{{ asset('avatars/19.png') }}"
                                        alt="1.png"></div>
                                <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar"
                                        onclick="asignarURL('avatars/20.png')" src="{{ asset('avatars/20.png') }}"
                                        alt="1.png"></div>
                            </div>
                        </div>
                        <div class="tab-pane" id="tab2" role="tabpanel" aria-labelledby="base-tab2">
                            <div class="row">
                                <div class="col-4 colavatar"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar"
                                        onclick="asignarURL('avatars/21.png')" src="{{ asset('avatars/21.png') }}"
                                        alt="1.png"></div>
                                <div class="col-4 colavatar"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar"
                                        onclick="asignarURL('avatars/22.png')" src="{{ asset('avatars/22.png') }}"
                                        alt="1.png"></div>
                                <div class="col-4 colavatar"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar"
                                        onclick="asignarURL('avatars/23.png')" src="{{ asset('avatars/23.png') }}"
                                        alt="1.png"></div>
                            </div>
                            <div class="row">
                                <div class="col-4 colavatar"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar"
                                        onclick="asignarURL('avatars/24.png')" src="{{ asset('avatars/24.png') }}"
                                        alt="1.png"></div>
                                <div class="col-4 colavatar"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar"
                                        onclick="asignarURL('avatars/25.png')" src="{{ asset('avatars/25.png') }}"
                                        alt="1.png"></div>
                                <div class="col-4 colavatar"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar"
                                        onclick="asignarURL('avatars/26.png')" src="{{ asset('avatars/26.png') }}"
                                        alt="1.png"></div>
                            </div>
                            <div class="row">
                                <div class="col-4 colavatar"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar"
                                        onclick="asignarURL('avatars/27.png')" src="{{ asset('avatars/27.png') }}"
                                        alt="1.png"></div>
                                <div class="col-4 colavatar"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar"
                                        onclick="asignarURL('avatars/28.png')" src="{{ asset('avatars/28.png') }}"
                                        alt="1.png"></div>
                                <div class="col-4 colavatar"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar"
                                        onclick="asignarURL('avatars/29.png')" src="{{ asset('avatars/29.png') }}"
                                        alt="1.png"></div>
                            </div>
                            <div class="row">
                                <div class="col-4 colavatar"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar"
                                        onclick="asignarURL('avatars/30.png')" src="{{ asset('avatars/30.png') }}"
                                        alt="1.png"></div>
                                <div class="col-4 colavatar"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar"
                                        onclick="asignarURL('avatars/31.png')" src="{{ asset('avatars/31.png') }}"
                                        alt="1.png"></div>
                                <div class="col-4 colavatar"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar"
                                        onclick="asignarURL('avatars/32.png')" src="{{ asset('avatars/32.png') }}"
                                        alt="1.png"></div>
                            </div>
                            <div class="row">
                                <div class="col-4 colavatar"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar"
                                        onclick="asignarURL('avatars/33.png')" src="{{ asset('avatars/33.png') }}"
                                        alt="1.png"></div>
                                <div class="col-4 colavatar"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar"
                                        onclick="asignarURL('avatars/34.png')" src="{{ asset('avatars/34.png') }}"
                                        alt="1.png"></div>
                                <div class="col-4 colavatar"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" alt="Avatar"
                                        onclick="asignarURL('avatars/35.png')" src="{{ asset('avatars/35.png') }}"
                                        alt="1.png"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade text-left" id="modal_diccionario" tabindex="-1" role="dialog"
        aria-labelledby="myModalLabel17" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header" style="margin: 15px;align-items: center;background-color: #a1eaee;">
                    <h4 class="modal-title" id="myModalLabel17">Diccionario <strong>BiblioPED</strong></h4>
                    <button style="color: white;opacity: 1;font-size: 22px;background-color: red;border-radius: 50%;height: 54px;width: 54px;border: 7px solid white;display: flex;justify-content: center;align-items: center;position: absolute;right: 23px;top: 21px;" type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">×</span>
                    </button>
                </div>
                @if (!Session::has('logueado'))
                <div class="modal-body" style="padding: 25px; text-align: center">
                    <p style="font-size: 20px; color: #009199; font-weight: bold">Inicia sesión para consultar el diccionario.</p>
                    <button type="button" class="btn btn-primary" onclick="$('#modal_diccionario').one('hidden.bs.modal', function () { $('#modalLoginForm').modal('show'); }).modal('hide');"><i class="fas fa-sign-in-alt"></i> Ingresar</button>
                </div>
                @else
                <div class="modal-body" style="padding: 25px">
                    <h3 style="font-size: 20px; color: #009199; font-weight: bold">Escribe una palabra en la caja de
                        texto para encontrar su definición.</h3>
                    <br>
                    <div class="row">
                        <div class="col-4">
                            <input type="text" id="palabra_buscar" class="form-control"
                                placeholder="Ingresa una palabra...">
                        </div>
                        <div class="col-1" style="display: flex; justify-content: center; align-items: center">
                            <button onclick="buscarPablabraDiccionario(null)" class="btn btn-success"><i
                                    class="fas fa-search"></i></button>
                        </div>
                    </div>
                    <br>
                    <div id="sugerencias" style="display: none; width: 100%; flex-wrap: wrap;">
                        
                    </div>
                    <p style="font-size: 20px; color: #009199; font-style: italic;" id="mensaje_opcional"></p>
                    <p style="font-size: 20px; max-height: 225px;; font-size: 20px;overflow-y: auto;" id="definicion"></p>
                    <hr>
                    @if(isset($imagenes) && count($imagenes) > 0)
                    <strong style='font-style: italic; font-size: 20px'>Imagenes relacionadas</strong><br>
                    <div id="imagenes_palabra" style="display: flex; justify-content: space-around; align-items: center">

                    </div>
                    @endif
                </div>
                @endif
            </div>
        </div>
    </div>

    <div style="display: none; position: fixed; z-index: 10000; width: 100%; top: 0; height: 100vh;"
        id="errorNavegador">
        <div class="permission_denied">
            <div id="tsparticles"></div>
            <div class="denied__wrapper">
                <h1>BiblioPED</h1>
                <h3>
                    Para una mejor experiencia se recomienda utilizar el navegador
                    <strong>( <img loading="lazy" style="width: 23px" src="/images/google.png" alt=""> Google Chrome
                        )</strong>
                </h3>
                <img id="astronaut" loading="lazy" src="images/astronaut.svg" alt="" />
                <img id="planet" loading="lazy" src="images/planet.svg" alt="" />
            </div>
        </div>
    </div>

    <div id="app"></div>
    
    <!-- BEGIN: Footer-->
    <footer class="footer fixed-bottom footer-dark navbar-shadow">
        <p class="clearfix blue-grey lighten-2 text-sm-center mb-0 px-2 container center-layout"><span
                class="float-md-left d-block d-md-inline-block">Copyright &copy; {{ date('Y') }} <a
                    class="text-bold-800 grey darken-2" href="https://1.envato.market/pixinvent_portfolio"
                    target="_blank">LEER INGENIERIA S.A.S </a></span><span class="float-md-right d-none d-lg-block">Tu
                biblioteca al alcance <i style="color: #fc4f00" class="fa fa-book"></i></span></p>
    </footer>
    <!-- END: Footer-->


    <script src="{{ asset('tema/'.($tema['js'] ?? 'tema.js')) }}"></script>
    <!-- BEGIN: Vendor JS-->
    <!-- BEGIN Vendor JS-->

    <!-- BEGIN: Page Vendor JS-->
    <!-- END: Page Vendor JS-->

    <!-- BEGIN: Theme JS-->
    <!-- END: Theme JS-->

    <!-- BEGIN: Page JS-->
    <!-- END: Page JS-->


</body>

</html>
