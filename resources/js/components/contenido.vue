<template lang="">
    <div>
        <div id="colores" class="colores">
          <div id="coloresesconder" @click="escondermostrar">
            <i class="fas fa-angle-double-left" style="color: #7e7f81;"></i>
          </div>
          <div class="color" id="color1" @click="seleccionarcolor(1)"></div>
          <div class="color" id="color2" @click="seleccionarcolor(2)"></div>
          <div class="color" id="color3" @click="seleccionarcolor(3)"></div>
          <div class="color" id="color4" @click="seleccionarcolor(4)"></div>
          <div class="color" id="color5" @click="seleccionarcolor(5)"></div>
        </div>
        <div class="app-content container center-layout mt-2" style="max-width: 80%;">
            <div class="content-overlay"></div>
            <div class="content-wrapper" style="padding: 0.8rem">
                
                <div class="content-body">
                    <!-- Search form-->
                    <section id="search-website" class="card overflow-hidden">
                        <div class="card-header">
                            <h4 class="card-title">{{ $t('contenido.contenidoEncontrado') }}</h4>
                            <a class="heading-elements-toggle"><i class="fa fa-ellipsis-v font-medium-3"></i></a>
                            <div class="heading-elements">
                                <ul class="list-inline mb-0">
                                    <li data-toggle="tooltip" data-placement="top" title="Retroceder"><a @click="goBack"><i class="fa-2x fas fa-arrow-left"></i></a></li>
                                    <li data-toggle="tooltip" data-placement="top" title="Compartir"  v-if="sessionData.tipo_registro == 'docente'"><a type="button"  data-toggle="modal" data-target="#modalCompartir"><i class="fa-2x fas fa-share-alt"></i></a></li>
                                    <li data-toggle="tooltip" data-placement="top" title="Crear Foro" v-if="sessionData.tipo_registro == 'docente'"><a type="button"  data-toggle="modal" data-target="#modalForo"><i class="fa-2x fas fa-comments"></i></a></li>
                                    <li data-toggle="tooltip" data-placement="top" title="Marcar como favorito"><a @click="agregarFavorito"><i :class="favorito == true ? 'fas fa-star fa-2x' : 'fa-2x far fa-star'" :style="favorito ? 'color: var(--bp-primario-texto)' : 'color: #404e67'"></i></a></li>
                                    <li data-toggle="tooltip" data-placement="top" title="Preguntar a la IA" v-if="sessionData.asistente" id="boton-asistente"><a type="button" @click="mostrarChatLateral()"><i class="fa-2x fas fa-robot"></i></a></li>
                                    <li data-toggle="tooltip" data-placement="top" title="Maximizar"><a data-action="expand"><i class="fa-2x fas fa-compress"></i></a></li>
                                </ul>
                            </div>
                        </div>
                        <div class="card-content collapse show">
                            <div id="search-results" class="card-body">
                                <div style="width: 100%;">
                                    <Skeleton v-if="loading"></Skeleton>
                                </div>
                                <div id="content" v-html="$sanear(contenido_html)"></div>
    
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </div>
        <div class="guardar_seleccion" id="guardar_seleccion" style="opacity: 0; z-index: 50; width: 100%; height: 100%; background-color: #000000d4; position: fixed; top: 0;">
            <div style="position: absolute; right: 132px; bottom: 154px; text-align: center">
                <h2 style="font-weight: bold; color: white">{{ $t('contenido.paraGuardarLaSeleccion') }} <br> haga click en el icono de "Guardar"</h2>
                <img class="imagen_flecha" src="/img/flecha.png" alt="">
            </div>
        </div>
        <button @click="guardarSeleccion" style="position: fixed; right: 20px; top: 84%; z-index: 100;" type="button" aria-label="Guardar selección" class="btn btn-float btn-float-lg btn-outline-primary btn-round">
            <i class="fa fa-save"></i>
        </button>

        <div class="modal fade text-left" id="modalCompartir" tabindex="-1" role="dialog" aria-labelledby="myModalLabel17" aria-hidden="true" data-backdrop="static">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header" style="background-color: #1976d2; color: white;">
                        <h4 class="modal-title" id="myModalLabel17">{{ $t('contenido.seleccionaLosEstudiantesConLos') }}</h4>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-4">
                                <fieldset class="form-group position-relative has-icon-left">
                                    <select v-model="gradoSelect" name="grado" class="form-control">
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
                                    <select v-model="grupoSelect" name="grupo" class="form-control">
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
                                    <select v-model="jornadaSelect" name="jornada" class="form-control">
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
                                <button type="button" @click="filtrarEstudiantes(1)" class="btn btn-success"><i class="fas fa-search"></i></button>
                            </div>
                        </div>
                        <hr>
                        <div class="table-responsive">
                            <table id="estudiantes_filtrados" class="table">
                                <thead>
                                    <tr>
                                        <th><input type="checkbox" id="select-all" /></th>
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
                    <div class="modal-footer">
                        <button type="button" @click="compartirContenido" class="btn btn-outline-primary"><i class="fas fa-share"></i> {{ $t('contenido.compartir') }}</button>
                        <button type="button" @click="vaciarArray('#modalCompartir')" class="btn grey btn-outline-secondary" data-dismiss="modal"><i class="fas fa-times"></i> {{ $t('comun.cerrar') }}</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade text-left" id="modalForo" tabindex="-1" role="dialog" aria-labelledby="myModalLabel17" aria-hidden="true" data-backdrop="static">
            <div class="modal-dialog modal-xl" role="document">
                <div class="modal-content">
                    <div class="modal-header" style="background-color: #1976d2; color: white;">
                        <h4 class="modal-title" id="myModalLabel17">{{ $t('contenido.crearForo') }}</h4>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-lg-6">
                                <h3 style="color: #ff425c;"><strong>1. </strong>{{ $t('contenido.informacionGeneralDelForo') }}</h3>
                                <hr>
                                <div class="row" style="margin: 0px">
                                    <label for="pregunta"><strong>{{ $t('contenido.tituloDeTuForo') }}</strong></label>
                                    <input type="text" v-model="tituloForo" class="form-control" name="titulo_foro" id="titulo_foro">
                                </div>
                                <br>
                                <div class="row" style="margin: 0px">
                                    <label for="pregunta"><strong>{{ $t('contenido.describeElTemaDeTu') }}</strong></label>
                                    <QuillEditor  style="height: 300px; width: 100%" theme="snow" toolbar="full" />
                                </div>
                            </div>  
                            <div class="col-lg-6">
                                <h3 style="color: #ff425c;"><strong>2. </strong>{{ $t('contenido.seleccionaLosEstudiantesParaLo') }}</h3>
                                <hr>
                                <br>
                                <div class="row">
                                    <div class="col-4">
                                        <fieldset class="form-group position-relative has-icon-left">
                                            <select v-model="gradoSelect" name="grado" class="form-control">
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
                                            <select v-model="grupoSelect" name="grupo" class="form-control">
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
                                            <select v-model="jornadaSelect" name="jornada" class="form-control">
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
                                                <th><input type="checkbox" id="select-all-2" /></th>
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
                        <button type="button" @click="crearForo" class="btn btn-outline-primary"><i class="fas fa-share"></i> {{ $t('contenido.crearForo') }}</button>
                        <button type="button" @click="vaciarArray('#modalForo')" class="btn grey btn-outline-secondary" data-dismiss="modal"><i class="fas fa-times"></i> {{ $t('comun.cerrar') }}</button>
                    </div>
                </div>
            </div>
        </div>

        <div id="chat_lateral_container">
            <div id="overlay_chat_lateral" style="opacity:0"></div>
            <div id="chat_lateral" style="right: -40%;">
                <div class="modal-content" style="height: 100%;">
                    <div class="modal-header d-flex justify-content-between align-items-center" style="background-color: #1976d2; color: white;">
                        <div style="position: relative;">
                            <h3>{{ titulo_contenido }}</h3>
                            <h4 class="modal-title" id="myModalLabel17">{{ $t('contenido.hazCualquierConsultaSobreEl') }}</h4>
                        </div>
                        <button type="button" @click="cerrarModalResumen" class="btn btn-danger boton_circular"><i class="fas fa-times"></i></button>
                    </div>
                    <div class="modal-body p-1">
                        <div class="chat_container p-1">
                            <template v-for="(item, index) in lista_mensajes" :key="index">
                                <div class="caja_chat_usuario" v-if="item.role == 'user'">
                                    <div class="mensaje"> 
                                        <p>{{ item.content }}</p>
                                    </div>
                                </div>
                                <div v-else class="caja_chat_respuesta">
                                    <div class="avatar_bot">
                                        <img src="/images/bot.png" alt="Usuario" class="img-fluid">
                                    </div>
                                    <div class="mensaje">
                                        <p v-html="$sanear(item.content)"></p>
                                    </div>
                                </div>
                            </template>
                            <div v-if="loading_resumen && !esperando_primer_mensaje" class="caja_chat_respuesta">
                                <div class="avatar_bot">
                                    <img src="/images/bot.png" alt="Usuario" class="img-fluid">
                                </div>
                                <div class="mensaje">
                                    <p v-html="$sanear(resultado_resumen)"></p>
                                </div>
                            </div>
                            <div v-if="esperando_primer_mensaje" class="caja_chat_respuesta">
                                <div class="avatar_bot">
                                    <img src="/images/bot.png" alt="Usuario" class="img-fluid">
                                </div>
                                <div class="mensaje">
                                    <p>{{ $t('contenido.pensandoRespuesta') }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="row caja_pregunta d-flex justify-content-center align-items-center p-2">
                            <div class="col-11">
                                <div
                                    id="miInput"
                                    contenteditable="true"
                                    class="input-editable"
                                    @input="onInputEditable"
                                    data-placeholder="Escribe aquí..."
                                ></div>
                            </div>
                            <div class="col-1">
                                <button type="button" @click="realizarResumenIA" class="btn btn-primary boton_circular"><i class="fas fa-paper-plane"></i></button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</template>
<script src="./contenido.script.js"></script>
<style src="./contenido.css"></style>