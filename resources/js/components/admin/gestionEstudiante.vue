<template lang="">
    <div>
        <h1>{{ $t('gestionEstudiante.gestionDeEstudiantes') }}</h1>
        <hr>
        <section class="users-list-wrapper">
            <div class="users-list-filter px-1">
                <form>
                    <div class="row border border-light rounded py-2 mb-2">
                        <div class="col-12 col-sm-6 col-lg-3 d-flex align-items-center">
                            <button type="button" data-toggle="modal" data-target="#modalRegistroEstudiante" class="btn btn-block btn-primary glow"><i class="fas fa-user-plus"></i> {{ $t('gestionEstudiante.nuevoEstudiante') }}</button>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-5">
                            
                        </div>
                        <div class="col-12 col-sm-6 col-lg-3">
                            <label for="users-list-status">{{ $t('gestionEstudiante.estado') }}</label>
                            <fieldset class="form-group">
                                <select v-model="filtro" class="form-control" id="users-list-status">
                                    <option value="todos">{{ $t('gestionEstudiante.todos') }}</option>
                                    <option value="Activo">{{ $t('gestionEstudiante.activo') }}</option>
                                    <option value="Inactivo">{{ $t('gestionEstudiante.inactivo') }}</option>
                                </select>
                            </fieldset>
                        </div>
                        <div class="col-12 col-sm-6 col-lg-1  d-flex align-items-center">
                            <button @click="filtrarDatos" type="button" class="btn btn-block btn-warning glow"><i class="fas fa-search"></i></button>
                        </div>
                       
                    </div>
                </form>
            </div>
            <div class="users-list-table">
                <div class="card">
                    <div class="card-content">
                        <div class="card-body">
                            <!-- datatable start -->
                            <div class="table-responsive">
                                <table id="users-list-datatable" class="table">
                                    <thead>
                                        <tr>
                                            <th>{{ $t('comun.nombre') }}</th>
                                            <th>{{ $t('gestionEstudiante.sexo') }}</th>
                                            <th>{{ $t('comun.grado') }}</th>
                                            <th>{{ $t('comun.grupo') }}</th>
                                            <th>{{ $t('comun.jornada') }}</th>
                                            <th>{{ $t('gestionEstudiante.eMail') }}</th>
                                            <th>{{ $t('gestionEstudiante.estado') }}</th>
                                            <th>{{ $t('comun.opciones') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="(item, index) in estudiantesFiltrados" :key="index">
                                            <td>{{ item.nombre }}</td>
                                            <td>{{ item.sexo }}</td>
                                            <td>{{ item.grado }}</td>
                                            <td>{{ item.grupo }}</td>
                                            <td>{{ item.jornada }}</td>
                                            <td>{{ item.correo }}</td>
                                            <td style="text-align: center">
                                                <span v-if="item.estado == undefined || item.estado == 'Activo'" class="badge badge-success">{{ $t('gestionEstudiante.activo') }}</span>
                                                <span v-else class="badge badge-danger">{{ $t('gestionEstudiante.inactivo') }}</span>
                                            </td>
                                            <td style="text-align: center">
                                                <a  @click="datosEditar = item" style="margin-left: 10px; text-align: center; padding: 0.35rem 0.5rem !important;"  data-toggle="modal" data-target="#modalEditarEstudiante" class="btn btn-warning" type="button"><i style="color: white" class="fas fa-edit"></i></a>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <!-- datatable ends -->
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <div class="modal fade text-left" id="modalRegistroEstudiante" tabindex="-1" role="dialog"
            aria-labelledby="myModalLabel17" aria-hidden="true">
            <div class="modal-dialog modal-lg" role="document" style="margin-top: 4%;">
                <div class="modal-content">
                    <div class="modal-body">
                        <section class="row flexbox-container">
                            <div class="col-12 d-flex align-items-center justify-content-center">
                                <div class="col-lg-12 col-md-8 col-10  p-0">
                                    <div class="card border-grey border-lighten-3 px-1 py-1 m-0" style="box-shadow: none">
                                        <div class="card-header border-0">
                                            <div class="card-title text-center">
                                                <img src="img/logo_1.png" style="height: 90px;"
                                                    alt="branding logo">
                                            </div>

                                        </div>
                                        <div class="card-content">
                                            <p
                                                class="card-subtitle line-on-side text-muted text-center font-small-3 mx-2 my-1">
                                                <span>{{ $t('gestionEstudiante.ingreseLosSiguientesDatos') }}</span></p>
                                            <div class="card-body">
                                                <form class="form-horizontal" id="miFormulario2" method="POST">
                                                    <div class="row">
                                                        <div class="col-6">
                                                            <fieldset class="form-group position-relative has-icon-left">
                                                                <input type="text" class="form-control" v-model="datosRegistro.nombre" name="nombre"
                                                                    placeholder="Ingrese su nombre" required>
                                                                <div class="form-control-position">
                                                                    <i class="feather icon-user"></i>
                                                                </div>
                                                            </fieldset>
                                                        </div>
                                                        <div class="col-5">
                                                            <fieldset class="form-group position-relative has-icon-left">
                                                                <select v-model="datosRegistro.sexo" name="sexo" class="form-control">
                                                                    <option value="">{{ $t('gestionEstudiante.seleccioneSuSexo') }}</option>
                                                                    <option value="Masculino">{{ $t('gestionEstudiante.masculino') }}</option>
                                                                    <option value="Femenino">{{ $t('gestionEstudiante.femenino') }}</option>
                                                                </select>
                                                                <div class="form-control-position">
                                                                    <i class="fas fa-user"></i>
                                                                </div>
                                                            </fieldset>
                                                        </div>
                                                        <div class="col-1" style="padding-top: 4px">
                                                            <div class="avatar">
                                                                <img style="width: 155%; max-width: 154%;"
                                                                    data-toggle="modal" data-target="#modal_avatar2"
                                                                    id="imagen_avatar2"
                                                                    src="avatars/default.png"
                                                                    alt="avatar">
                                                                <i></i>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="row">
                                                        <div class="col-4">
                                                            <fieldset class="form-group position-relative has-icon-left">
                                                                <select v-model="datosRegistro.grado" name="grado" class="form-control">
                                                                    <option value="">{{ $t('gestionEstudiante.seleccioneSuGrado') }}</option>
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
                                                            <fieldset class="form-group position-relative has-icon-left">
                                                                <select v-model="datosRegistro.grupo" name="grupo" class="form-control">
                                                                    <option value="">{{ $t('gestionEstudiante.seleccioneSuGrupo') }}</option>
                                                                    <option value="Grupo 1">{{ $t('comun.grupo1') }}</option>
                                                                    <option value="Grupo 2">{{ $t('comun.grupo2') }}</option>
                                                                    <option value="Grupo 3">{{ $t('comun.grupo3') }}</option>
                                                                    <option value="Grupo 4">{{ $t('comun.grupo4') }}</option>
                                                                    <option value="Grupo 5">{{ $t('comun.grupo5') }}</option>
                                                                    <option value="Grupo 6">{{ $t('comun.grupo6') }}</option>
                                                                    <option value="Grupo 7">{{ $t('comun.grupo7') }}</option>
                                                                    <option value="Grupo 8">{{ $t('comun.grupo8') }}</option>
                                                                    <option value="Grupo 9">{{ $t('comun.grupo9') }}</option>
                                                                    <option value="Grupo 10">{{ $t('comun.grupo10') }}</option>
                                                                </select>
                                                                <div class="form-control-position">
                                                                    <i class="fas fa-users"></i>
                                                                </div>
                                                            </fieldset>
                                                        </div>
                                                        <div class="col-4">
                                                            <fieldset class="form-group position-relative has-icon-left">
                                                                <select v-model="datosRegistro.jornada" name="jornada" class="form-control">
                                                                    <option value="">{{ $t('comun.jornada') }}</option>
                                                                    <option value="Mañana">{{ $t('comun.manana') }}</option>
                                                                    <option value="Tarde">{{ $t('comun.tarde') }}</option>
                                                                    <option value="Continua">{{ $t('comun.continua') }}</option>
                                                                </select>
                                                                <div class="form-control-position">
                                                                    <i class="fas fa-sun"></i>
                                                                </div>
                                                            </fieldset>
                                                        </div>
                                                    </div>
                                                    <div class="row">
                                                        <div class="col-6">
                                                            <fieldset class="form-group position-relative has-icon-left">
                                                                <input v-model="datosRegistro.correo" type="text" class="form-control" name="correo"
                                                                    placeholder="Ingrese un usuario" required>
                                                                <div class="form-control-position">
                                                                    <i class="feather icon-mail"></i>
                                                                </div>
                                                            </fieldset>
                                                        </div>
                                                        <div class="col-6">
                                                            <fieldset class="form-group position-relative has-icon-left">
                                                                <input type="password" autocomplete="new-password" class="form-control"
                                                                    name="password_re" v-model="datosRegistro.password" placeholder="Ingrese su contraseña"
                                                                    >
                                                                <div class="form-control-position">
                                                                    <i class="fa fa-key"></i>
                                                                </div>
                                                            </fieldset>
                                                        </div>
                                                    </div>
                                                    <hr>
                                                </form>
                                            </div>
                                            <div class="card-body"
                                                style="display: flex; padding: 0.5rem; justify-content: space-between;">
                                                <button @click="registro_estudiante()" style="width: 48%" id="btnRegistrar"
                                                    class="btn btn-outline-success btn-block"><i
                                                        class="feather icon-user"></i> {{ $t('gestionEstudiante.registrarEstudiante') }}</button>
                                                <button data-dismiss="modal" aria-label="Close"
                                                    style="width: 48%; margin: 0"
                                                    class="btn btn-outline-danger btn-block"><i
                                                        class="feather icon-x"></i> {{ $t('comun.cancelar') }}</button>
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

        <div class="modal fade text-left" id="modalEditarEstudiante" tabindex="-1" role="dialog"
            aria-labelledby="myModalLabel17" aria-hidden="true">
            <div class="modal-dialog modal-lg" role="document" style="margin-top: 4%;">
                <div class="modal-content">
                    <div class="modal-body">
                        <section class="row flexbox-container">
                            <div class="col-12 d-flex align-items-center justify-content-center">
                                <div class="col-lg-12 col-md-8 col-10  p-0">
                                    <div class="card border-grey border-lighten-3 px-1 py-1 m-0" style="box-shadow: none">
                                        <div class="card-header border-0">
                                            <div class="card-title text-center">
                                                <img src="img/logo_1.png" style="height: 90px;"
                                                    alt="branding logo">
                                            </div>

                                        </div>
                                        <div class="card-content">
                                            <p
                                                class="card-subtitle line-on-side text-muted text-center font-small-3 mx-2 my-1">
                                                <span>{{ $t('gestionEstudiante.ingreseLosSiguientesDatos') }}</span></p>
                                            <div class="card-body">
                                                <form class="form-horizontal" id="miFormulario2" method="POST">
                                                    <div class="row">
                                                        <div class="col-6">
                                                            <fieldset class="form-group position-relative has-icon-left">
                                                                <input type="text" class="form-control" v-model="datosEditar.nombre" name="nombre"
                                                                    placeholder="Ingrese su nombre" required>
                                                                <div class="form-control-position">
                                                                    <i class="feather icon-user"></i>
                                                                </div>
                                                            </fieldset>
                                                        </div>
                                                        <div class="col-5">
                                                            <fieldset class="form-group position-relative has-icon-left">
                                                                <select v-model="datosEditar.sexo" name="sexo" class="form-control">
                                                                    <option value="">{{ $t('gestionEstudiante.seleccioneSuSexo') }}</option>
                                                                    <option value="Masculino">{{ $t('gestionEstudiante.masculino') }}</option>
                                                                    <option value="Femenino">{{ $t('gestionEstudiante.femenino') }}</option>
                                                                </select>
                                                                <div class="form-control-position">
                                                                    <i class="fas fa-user"></i>
                                                                </div>
                                                            </fieldset>
                                                        </div>
                                                        <div class="col-1" style="padding-top: 4px">
                                                            <div class="avatar">
                                                                <img style="width: 155%; max-width: 154%;"
                                                                    id="imagen_avatar2"
                                                                    src="avatars/default.png"
                                                                    alt="avatar">
                                                                <i></i>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="row">
                                                        <div class="col-4">
                                                            <fieldset class="form-group position-relative has-icon-left">
                                                                <select v-model="datosEditar.grado" name="grado" class="form-control">
                                                                    <option value="">{{ $t('gestionEstudiante.seleccioneSuGrado') }}</option>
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
                                                            <fieldset class="form-group position-relative has-icon-left">
                                                                <select v-model="datosEditar.grupo" name="grupo" class="form-control">
                                                                    <option value="">{{ $t('gestionEstudiante.seleccioneSuGrupo') }}</option>
                                                                    <option value="Grupo 1">{{ $t('comun.grupo1') }}</option>
                                                                    <option value="Grupo 2">{{ $t('comun.grupo2') }}</option>
                                                                    <option value="Grupo 3">{{ $t('comun.grupo3') }}</option>
                                                                    <option value="Grupo 4">{{ $t('comun.grupo4') }}</option>
                                                                    <option value="Grupo 5">{{ $t('comun.grupo5') }}</option>
                                                                    <option value="Grupo 6">{{ $t('comun.grupo6') }}</option>
                                                                    <option value="Grupo 7">{{ $t('comun.grupo7') }}</option>
                                                                    <option value="Grupo 8">{{ $t('comun.grupo8') }}</option>
                                                                    <option value="Grupo 9">{{ $t('comun.grupo9') }}</option>
                                                                    <option value="Grupo 10">{{ $t('comun.grupo10') }}</option>
                                                                </select>
                                                                <div class="form-control-position">
                                                                    <i class="fas fa-users"></i>
                                                                </div>
                                                            </fieldset>
                                                        </div>
                                                        <div class="col-4">
                                                            <fieldset class="form-group position-relative has-icon-left">
                                                                <select v-model="datosEditar.jornada" name="jornada" class="form-control">
                                                                    <option value="">{{ $t('comun.jornada') }}</option>
                                                                    <option value="Mañana">{{ $t('comun.manana') }}</option>
                                                                    <option value="Tarde">{{ $t('comun.tarde') }}</option>
                                                                    <option value="Continua">{{ $t('comun.continua') }}</option>
                                                                </select>
                                                                <div class="form-control-position">
                                                                    <i class="fas fa-sun"></i>
                                                                </div>
                                                            </fieldset>
                                                        </div>
                                                    </div>
                                                    <div class="row">
                                                        <div class="col-5">
                                                            <fieldset class="form-group position-relative has-icon-left">
                                                                <input v-model="datosEditar.correo" type="text" class="form-control" name="correo"
                                                                    placeholder="Ingrese un usuario" required>
                                                                <div class="form-control-position">
                                                                    <i class="feather icon-mail"></i>
                                                                </div>
                                                            </fieldset>
                                                        </div>
                                                        <div class="col-4">
                                                            <fieldset class="form-group position-relative has-icon-left">
                                                                <input type="password" autocomplete="new-password" class="form-control"
                                                                    name="password_re" v-model="datosEditar.password" placeholder="Ingrese su contraseña"
                                                                    >
                                                                <div class="form-control-position">
                                                                    <i class="fa fa-key"></i>
                                                                </div>
                                                            </fieldset>
                                                        </div>
                                                        <div class="col-3" style="padding: 0">
                                                            <fieldset class="form-group position-relative has-icon-left">
                                                                <select class="form-control" name="estado" id="estado" v-model="datosEditar.estado">
                                                                    <option value="Activo">{{ $t('gestionEstudiante.activo') }}</option>
                                                                    <option value="Inactivo">{{ $t('gestionEstudiante.inactivo') }}</option>
                                                                </select>
                                                                <div class="form-control-position">
                                                                    <i v-if="datosEditar.estado == 'Activo'" style="color: green" class="fas fa-toggle-on"></i>
                                                                    <i v-else style="color: red" class="fas fa-toggle-off"></i>
                                                                </div>
                                                            </fieldset>
                                                        </div>
                                                    </div>
                                                    <hr>
                                                </form>
                                            </div>
                                            <div class="card-body"
                                                style="display: flex; padding: 0.5rem; justify-content: space-between;">
                                                <button @click="editar_estudiante()" style="width: 48%" id="btnRegistrar"
                                                    class="btn btn-outline-success btn-block"><i
                                                        class="feather icon-user"></i> {{ $t('gestionEstudiante.editarEstudiante') }}</button>
                                                <button data-dismiss="modal" aria-label="Close"
                                                    style="width: 48%; margin: 0"
                                                    class="btn btn-outline-danger btn-block"><i
                                                        class="feather icon-x"></i> {{ $t('comun.cancelar') }}</button>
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

        <avatar-modal @elegir="asignarURL2" />
    </div>
</template>
<script src="./gestionEstudiante.script.js"></script>
<style src="./gestionEstudiante.css"></style>