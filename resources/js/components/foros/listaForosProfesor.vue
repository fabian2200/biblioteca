<template lang="">
    <div style="background-color: #f5f7fa">
        <div class="app-content container center-layout mt-2" style="max-width: 90%;">
            <div class="content-overlay"></div>
            <div class="content-wrapper" style="padding: 0.8rem">
                <div class="content-header row">
                    <div class="content-header-left col-md-6 col-12 mb-2">
                        <h3 class="content-header-title mb-0">{{ $t('comun.foros') }}</h3>
                        <div class="row breadcrumbs-top">
                            <div class="breadcrumb-wrapper col-12">
                                <ol class="breadcrumb">
                                    <li class="breadcrumb-item"><a href="/">{{ $t('comun.inicio') }}</a>
                                    </li>
                                    <li class="breadcrumb-item"><a href="/foros-profesor">{{ $t('comun.foros') }}</a>
                                    </li>
                                    
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="content-body">
                    <!-- Search form-->
                    <section id="search-website" class="card overflow-hidden">
                        <div class="card-header">
                            <h4 class="card-title">{{ $t('forosProfesor.listaDeForosQueHa') }}</h4>
                            <a class="heading-elements-toggle"><i class="fa fa-ellipsis-v font-medium-3"></i></a>
                            <div class="heading-elements">
                                <ul class="list-inline mb-0">
                                    <li><a @click="goBack"><i class="fas fa-arrow-left"></i></a></li>
                                    <li><a data-action="expand"><i class="fas fa-compress"></i></a></li>
                                </ul>
                            </div>
                        </div>
                        <div class="card-content collapse show" style="min-height: 450px">
                            <div id="search-results" class="card-body">
                                <div v-if="loading" style="width: 100%; position: absolute; height: 450px">
                                    <SkeletonTabla :mensaje="'Obteniendo datos...'"></SkeletonTabla>
                                </div>
                                <br>
                                <button @click="tipoRegistroEditar = 1" data-toggle="modal" data-target="#modalForoCrear" style="font-size: 20px" class="btn btn-success">{{ $t('forosProfesor.crearForo') }} <i class="fas fa-plus"></i></button>
                                <hr>
                                <div style="margin-top: 30px">
                                    <div class="table-responsive">
                                        <table id="lista_foros" class="table">
                                            <thead>
                                                <tr>
                                                    <th style="width: 20px"></th>
                                                    <th>{{ $t('comun.docente') }}</th>
                                                    <th style="width: 400px">{{ $t('comun.titulo') }}</th>
                                                    <th style="width: 100px; text-align: center">{{ $t('forosProfesor.participantes') }}</th>
                                                    <th style="width: 100px; text-align: center">{{ $t('forosProfesor.comentarios') }}</th>
                                                    <th style="width: 100px; text-align: center">{{ $t('forosProfesor.creado') }}</th>
                                                    <th style="width: 150px; text-align: center">{{ $t('comun.opciones') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr v-for="(item, index) in foros" :key="index">
                                                    <td style="text-align: center"><i :style="item.estado == 'Abierto' ? 'color: green' : 'color: red'" class="fas fa-circle"></i></td>
                                                    <td><img alt="" style="width: 30px; height: 30px" :src="item.profesor.imagen"> <strong>{{ item.profesor.nombre }}</strong> </td>
                                                    <td>{{ item.titulo }}</td>
                                                    <td style="text-align: center"><a @click="estudiantesUnForo = item.lista_estudiantes" style="color: var(--bp-primario-texto); text-decoration: underline" data-toggle="modal" data-target="#modalEstudiantesForo" type="button">{{ item.estudiantes.length }} Participantes</a></td>
                                                    <td style="text-align: center">{{ item.comentarios.length }} Comentarios</td>
                                                    <td style="text-align: center">{{ item.fecha }}</td>
                                                    <td style="text-align: center">
                                                        <a data-toggle="tooltip" data-placement="top" title="Ir al Foro" style="padding: 0.35rem 0.5rem !important;" class="btn btn-success" :href="'foro/'+item._id.$oid"><i class="fas fa-external-link-square-alt"></i></a>
                                                        <a @click="idForoEditar = item._id.$oid" style="margin-left: 10px; text-align: center; padding: 0.35rem 0.5rem !important;"  data-toggle="modal" data-target="#modalForoEditar" class="btn btn-warning" type="button"><i data-toggle="tooltip" data-placement="top" title="Agregar Personas" style="color: white" class="fas fa-user-plus"></i></a>
                                                        <a data-toggle="tooltip" data-placement="top" title="Cambiar Estado" @click="cambiarEstado(item)" style="margin-left: 10px; text-align: center; padding: 0.35rem 0.5rem !important;"  class="btn btn-danger" type="button"><i style="color: white" class="fas fa-sync-alt"></i></a>
                                                        <a @click="abrirEditarInfoForo(item)" data-toggle="tooltip" data-placement="top" title="Editar Foro" style="margin-left: 10px; text-align: center; padding: 0.35rem 0.5rem !important;"  class="btn btn-primary" type="button"><i style="color: white" class="fas fa-edit"></i></a>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </div>
        <div class="modal fade text-left" id="modalForoEditar" tabindex="-1" role="dialog" aria-labelledby="myModalLabel17" aria-hidden="true" data-backdrop="static">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header" style="background-color: #1976d2; color: white;">
                        <h4 class="modal-title" id="myModalLabel17">{{ $t('forosProfesor.agregarPersonasAForo') }}</h4>
                    </div>
                    <div class="modal-body">
                        <h3 style="color: #ff425c;">{{ $t('forosProfesor.seleccionaLosEstudiantesQueDes') }}</h3>
                        <br>
                        <div class="row">
                            <div class="col-4">
                                <fieldset class="form-group position-relative has-icon-left">
                                    <select v-model="gradoSelectEdit" name="grado" class="form-control">
                                        <option value="">{{ $t('comun.seleccioneUnGrado') }}</option>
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
                                    <select v-model="grupoSelectEdit" name="grupo" class="form-control">
                                        <option value="">{{ $t('comun.seleccioneUnGrupo') }}</option>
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
                            <div class="col-3" style="padding: 0">
                                <fieldset class="form-group position-relative has-icon-left">
                                    <select v-model="jornadaSelectEdit" name="jornada" class="form-control">
                                        <option value="">{{ $t('comun.jornada') }}</option>
                                        <option value="Mañana">{{ $t('comun.manana') }}</option>
                                        <option value="Tarde">{{ $t('comun.tarde') }}</option>
                                        <option value="Continua">{{ $t('comun.continua') }}</option>
                                    </select>
                                    <div class="form-control-position">
                                        <i class="fas fa-sun"></i>
                                    </div>
                                </fieldset>

                                <input type="hidden" name="tipo_registro" value="estudiante">
                            </div>
                            <div class="col-1" style="display: flex; height: 80%;">
                                <button type="button" @click="filtrarEstudiantes(2)" class="btn btn-success"><i class="fas fa-search"></i></button>
                            </div>
                        </div>
                        <hr>
                        <div class="table-responsive">
                            <table id="estudiantes_filtrados_foro" class="table">
                                <thead>
                                    <tr>
                                        <th><input type="checkbox" id="select-all-foro" /></th>
                                        <th>{{ $t('comun.nombre') }}</th>
                                        <th>{{ $t('comun.grupo') }}</th>
                                        <th>{{ $t('comun.grado') }}</th>
                                        <th>{{ $t('comun.jornada') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(item, index) in estudiantesFiltradosForo" :key="index">
                                        <td></td>
                                        <td>{{ item.nombre }}</td>
                                        <td>{{ item.grupo }}</td>
                                        <td>{{ item.grado }}</td>
                                        <td>{{ item.jornada }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>                       
                    </div>
                    <div class="modal-footer">
                        <button type="button" @click="editarForo" class="btn btn-outline-primary"><i class="fas fa-user-plus"></i> {{ $t('forosProfesor.agregarEstudiantes') }}</button>
                        <button type="button" @click="vaciarArray('#modalForo')" class="btn grey btn-outline-secondary" data-dismiss="modal"><i class="fas fa-times"></i> {{ $t('comun.cerrar') }}</button>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="modal fade text-left" id="modalEstudiantesForo" tabindex="-1" role="dialog" aria-labelledby="myModalLabel17" aria-hidden="true" data-backdrop="static">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header" style="background-color: #1976d2; color: white;">
                        <h4 class="modal-title" id="myModalLabel17">{{ $t('forosProfesor.listaDeEstudiantesQuePertenece') }}</h4>
                    </div>
                    <div class="modal-body">
                        <br>
                        <div class="table-responsive">
                            <table id="estudiantes_filtrados_foro" class="table">
                                <thead>
                                    <tr style="background-color: #16d39a94">
                                        <th>{{ $t('comun.nombre') }}</th>
                                        <th>{{ $t('comun.grupo') }}</th>
                                        <th>{{ $t('comun.grado') }}</th>
                                        <th>{{ $t('comun.jornada') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(item, index) in estudiantesUnForo" :key="index">
                                        <td><img alt="" style="width: 30px; height: 30px" :src="item.imagen"> <strong>{{ item.nombre }}</strong></td>
                                        <td>{{ item.grupo }}</td>
                                        <td>{{ item.grado }} º</td>
                                        <td>{{ item.jornada }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>                       
                    </div>
                    <div class="modal-footer">
                        <button type="button"  class="btn red btn-outline-danger" data-dismiss="modal"><i class="fas fa-times"></i> {{ $t('comun.cerrar') }}</button>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="modal fade text-left" id="modalForoCrear" tabindex="-1" role="dialog" aria-labelledby="myModalLabel17" aria-hidden="true" data-backdrop="static">
            <div class="modal-dialog modal-xl" role="document">
                <div class="modal-content">
                    <div class="modal-header" style="background-color: #1976d2; color: white;">
                        <h4 class="modal-title" id="myModalLabel17">{{ $t('forosProfesor.crearEditarForo') }}</h4>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-lg-6">
                                <h3 style="color: #ff425c;"><strong>1. </strong>{{ $t('forosProfesor.informacionGeneralDelForo') }}</h3>
                                <hr>
                                <div class="row" style="margin: 0px">
                                    <label for="pregunta"><strong>{{ $t('forosProfesor.tituloDeTuForo') }}</strong></label>
                                    <input type="text" v-model="tituloForo" class="form-control" name="titulo_foro" id="titulo_foro">
                                </div>
                                <br>
                                <div class="row" style="margin: 0px">
                                    <label for="pregunta"><strong>{{ $t('forosProfesor.describeElTemaDeTu') }}</strong></label>
                                    <QuillEditor  style="height: 300px; width: 100%" theme="snow" toolbar="full" />
                                </div>
                            </div>  
                            <div class="col-lg-6">
                                <h3 style="color: #ff425c;"><strong>2. </strong>{{ $t('forosProfesor.seleccionaLosEstudiantesParaLo') }}</h3>
                                <hr>
                                <br>
                                <div class="row">
                                    <div class="col-4">
                                        <fieldset class="form-group position-relative has-icon-left">
                                            <select :disabled="tipoRegistroEditar == 2" v-model="gradoSelect" name="grado" class="form-control">
                                                <option value="">{{ $t('comun.seleccioneUnGrado') }}</option>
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
                                            <select :disabled="tipoRegistroEditar == 2" v-model="grupoSelect" name="grupo" class="form-control">
                                                <option value="">{{ $t('comun.seleccioneUnGrupo') }}</option>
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
                                    <div class="col-3" style="padding: 0">
                                        <fieldset class="form-group position-relative has-icon-left">
                                            <select :disabled="tipoRegistroEditar == 2" v-model="jornadaSelect" name="jornada" class="form-control">
                                                <option value="">{{ $t('comun.jornada') }}</option>
                                                <option value="Mañana">{{ $t('comun.manana') }}</option>
                                                <option value="Tarde">{{ $t('comun.tarde') }}</option>
                                                <option value="Continua">{{ $t('comun.continua') }}</option>
                                            </select>
                                            <div class="form-control-position">
                                                <i class="fas fa-sun"></i>
                                            </div>
                                        </fieldset>

                                        <input type="hidden" name="tipo_registro" value="estudiante">
                                    </div>
                                    <div class="col-1" style="display: flex; height: 80%;">
                                        <button :disabled="tipoRegistroEditar == 2" type="button" @click="filtrarEstudiantes(1)" class="btn btn-success"><i class="fas fa-search"></i></button>
                                    </div>
                                </div>
                                <hr>
                                <div class="table-responsive">
                                    <table id="estudiantes_filtrados_foro_crear" class="table">
                                        <thead>
                                            <tr>
                                                <th><input type="checkbox" id="select-all-foro-crear" /></th>
                                                <th>{{ $t('comun.nombre') }}</th>
                                                <th>{{ $t('comun.grupo') }}</th>
                                                <th>{{ $t('comun.grado') }}</th>
                                                <th>{{ $t('comun.jornada') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(item, index) in estudiantesFiltrados" :key="index">
                                                <td></td>
                                                <td>{{ item.nombre }}</td>
                                                <td>{{ item.grupo }}</td>
                                                <td>{{ item.grado }}</td>
                                                <td>{{ item.jornada }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div> 
                            </div>    
                        </div>                      
                    </div>
                    <div class="modal-footer">
                        <button type="button" @click="crearForo" class="btn btn-outline-primary"><i class="fas fa-save"></i> {{ $t('forosProfesor.guardarInformacionForo') }}</button>
                        <button type="button" @click="vaciarArray2('#modalForoCrear')" class="btn grey btn-outline-danger" data-dismiss="modal"><i class="fas fa-times"></i> {{ $t('comun.cerrar') }}</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
<script src="./listaForosProfesor.script.js"></script>
<style src="./listaForosProfesor.css"></style>