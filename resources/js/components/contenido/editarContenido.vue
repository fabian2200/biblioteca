<template lang="">
    <div>
        <div v-if="loading" style="width: 100%; position: fixed; z-index: 1000; top: 0px; height: 100%">
            <SkeletonTabla :mensaje="'Guardando el contenido...'"></SkeletonTabla>
        </div>
        <div style="padding-left: 80px; padding-right: 80px" class="app-content content">
            <div class="content-overlay"></div>
            <div class="content-wrapper">
                <div class="content-header row">
                    <div class="content-header-left col-md-6 col-12 mb-2">
                        <h3 class="content-header-title mb-0">
                            Registro de contenido
                        </h3>
                        <div class="row breadcrumbs-top">
                            <div class="breadcrumb-wrapper col-12">
                                <ol class="breadcrumb">
                                    <li class="breadcrumb-item">
                                        <a href="/">Inicio</a>
                                    </li>
                                    <li class="breadcrumb-item">
                                        <a href="/registro-contenido"
                                            >Registro de contenido</a
                                        >
                                    </li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="content-body">
                    <!-- Form wizard with icon tabs section start -->
                    <section id="icon-tabs">
                        <div class="row">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h4 class="card-title"></h4>
                                        <a class="heading-elements-toggle"
                                            ><i
                                                class="fa fa-ellipsis-h font-medium-3"
                                            ></i
                                        ></a>
                                        <div class="heading-elements">
                                            <ul class="list-inline mb-0">
                                                <li>
                                                    <a @click="goBack"
                                                        ><i
                                                            class="fas fa-arrow-left"
                                                        ></i
                                                    ></a>
                                                </li>
                                                <li>
                                                    <a data-action="expand"
                                                        ><i
                                                            class="fas fa-compress"
                                                        ></i
                                                    ></a>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                    <div class="card-content collapse show">
                                        <div class="card-body" style="padding-bottom: 40px">
                                            <div class="container-fluid">
                                                <div class="row justify-content-center">
                                                    <div class="col-12">
                                                        <div>
                                                            <h2 id="heading">Siga los pasos para registrar un nuevo contenido</h2>
                                                            <p>Todos los campos son obloigatorios</p>
                                                            <form id="msform">
                                                                <ul id="progressbar">
                                                                    <li class="active" id="account"><strong>Tipo  contenido</strong></li>
                                                                    <li id="personal"><strong>Asignatura</strong></li>
                                                                    <li id="payment"><strong>Grado</strong></li>
                                                                    <li id="confirm"><strong>Contenido</strong></li>
                                                                </ul>
                                                                <br> <!-- fieldsets -->
                                                                <fieldset>
                                                                    <div class="form-card">
                                                                        <div class="row">
                                                                            <div class="col-7">
                                                                                <h2 class="fs-title">Donde desea subir el contenido</h2>
                                                                            </div>
                                                                            <div class="col-5">
                                                                                <h2 class="steps">Paso 1 - 4</h2>
                                                                            </div>
                                                                        </div> 
                                                                        <div class="row">
                                                                            <div class="col-lg-4">
                                                                                <div id="r01" class="card_radio" @click="select_radio_0('r01', 'card01')">
                                                                                    <input class="radio_b" value="asignatura"  type="radio" name="tipo_subida" id="card01">
                                                                                    <label for="card01">
                                                                                        <img src="/img/asignatura.png" width="170" height="120" alt="">
                                                                                    </label>
                                                                                </div>
                                                                            </div>
                                                                            <div class="col-lg-4">
                                                                                <div id="r02" class="card_radio" @click="select_radio_0('r02', 'card02')">
                                                                                    <input class="radio_b" value="modulo transversal"  type="radio" name="tipo_subida" id="card02">
                                                                                    <label for="card02">
                                                                                        <img src="/img/modulo.png" width="170" height="120" alt="">
                                                                                    </label>
                                                                                </div>
                                                                            </div>
                                                                            <div class="col-lg-4">
                                                                                <div id="r03" class="card_radio" @click="select_radio_0('r03', 'card03')">
                                                                                    <input class="radio_b" value="modulo e"  type="radio" name="tipo_subida" id="card03">
                                                                                    <label for="card03">
                                                                                        <img src="/img/modulo.png" width="170" height="120" alt="">
                                                                                    </label>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                        <br>
                                                                        <br>
                                                                        <div class="row">
                                                                            <div class="col-12">
                                                                                <h2 class="fs-title">Tipo de contenido</h2>
                                                                            </div>
                                                                        </div>
                                                                        <div class="row">
                                                                            <div class="col-lg-4">
                                                                                <div id="r1" class="card_radio" @click="select_radio_1('r1', 'card1')">
                                                                                    <input class="radio_b" value="normal" type="radio" name="tipo_contenido" id="card1">
                                                                                    <label for="card1">
                                                                                        <img src="/img/contenido_icon.png" width="170" height="120" alt="">
                                                                                    </label>
                                                                                </div>
                                                                            </div>
                                                                            <div class="col-lg-4">
                                                                                <div id="r2" class="card_radio" @click="select_radio_1('r2', 'card2')">
                                                                                    <input class="radio_b" value="video" type="radio" name="tipo_contenido" id="card2">
                                                                                    <label for="card2">
                                                                                        <img src="/img/video_icon.png" width="170" height="120" alt="">
                                                                                    </label>
                                                                                </div>
                                                                            </div>
                                                                            <div class="col-lg-4">
                                                                                <div id="r3" class="card_radio" @click="select_radio_1('r3', 'card3')">
                                                                                    <input class="radio_b" value="metafacto" type="radio" name="tipo_contenido" id="card3">
                                                                                    <label for="card3">
                                                                                        <img src="/img/imagen_icon.png" width="170" height="120" alt="">
                                                                                    </label>
                                                                                </div>
                                                                            </div>
                                                                        </div> 
                                                                    </div> 
                                                                    <br>
                                                                    <button  name="next" type="button" class="next_btn btn btn-primary mr-sm-1 mb-1 mb-sm-0">Siguiente <i class="fas fa-arrow-right"></i></button>
                                                                </fieldset>
                                                                <fieldset>
                                                                    <div class="form-card">
                                                                        <div class="row">
                                                                            <div class="col-7">
                                                                                <h2 class="fs-title">Asignatura a la cual cargara el contenido:</h2>
                                                                            </div>
                                                                            <div class="col-5">
                                                                                <h2 class="steps">Paso 2 - 4</h2>
                                                                            </div>
                                                                        </div>
                                                                        <div class="row">
                                                                            <div class="col-lg-3" v-for="(item, index) in asignaturas_filtradas" :key="index" style="margin-bottom: 20px">
                                                                                <div  :id="'ra'+index" :class="asignatura == item.nombre ? 'card_radio_active' : 'card_radio'" @click="select_radio_2('ra'+index, 'carda'+index)">
                                                                                    <input class="radio_b" :value="item.nombre" v-model="asignatura" type="radio" name="asignatura" :id="'carda'+index">
                                                                                    <label :for="'carda'+index">
                                                                                        <img :src="'/img/asignaturas/'+item.imagen" width="170" height="115" alt="">
                                                                                    </label>
                                                                                </div>
                                                                            </div>
                                                                        </div> 
                                                                    </div>
                                                                    <button  name="previous" type="button" class="previous_btn btn btn-secondary mr-sm-1 mb-1 mb-sm-0"><i class="fas fa-arrow-left"></i> Anterior</button>
                                                                    <button  name="next" type="button" class="next_btn btn btn-primary mr-sm-1 mb-1 mb-sm-0">Siguiente <i class="fas fa-arrow-right"></i></button>
                                                                </fieldset>
                                                                <fieldset>
                                                                    <div class="form-card">
                                                                        <div class="row">
                                                                            <div class="col-7">
                                                                                <h2 class="fs-title">Grado para el cual va dirigido el contenido:</h2>
                                                                            </div>
                                                                            <div class="col-5">
                                                                                <h2 class="steps">Paso 3 - 4</h2>
                                                                            </div>
                                                                        </div> 
                                                                        <div class="row" v-if="tipo_subida != 'modulo e'">
                                                                            <div class="col-lg-3" v-for="(item, index) in grados" :key="index" style="margin-bottom: 20px">
                                                                                <div  :id="'rg'+item" :class="grado == item ? 'card_radio_active' : 'card_radio'" @click="select_radio_3('rg'+item, 'cardg'+item)">
                                                                                    <input class="radio_b" :value="item" v-model="grado" type="radio" name="grado" :id="'cardg'+item">
                                                                                    <label :for="'cardg'+item">
                                                                                        <img :src="'/img/grados/'+item+'.png'" :width="item < 10 ? '120' : '200'" height="100" alt="">
                                                                                    </label>
                                                                                </div>
                                                                            </div>
                                                                        </div> 
                                                                        <div class="row" v-if="tipo_subida == 'modulo e'">
                                                                            <div class="col-lg-3" v-for="(item, index) in grados_modulo_e" :key="index" style="margin-bottom: 20px">
                                                                                <div  :id="'rg'+item" :class="grado == item ? 'card_radio_active' : 'card_radio'" @click="select_radio_3('rg'+item, 'cardg'+item)">
                                                                                    <input class="radio_b" :value="item" v-model="grado" type="radio" name="grado" :id="'cardg'+item">
                                                                                    <label :for="'cardg'+item">
                                                                                        <img :src="'/img/grados/'+item+'.png'" :width="item < 10 ? '120' : '200'" height="100" alt="">
                                                                                    </label>
                                                                                </div>
                                                                            </div>
                                                                        </div> 
                                                                    </div> 
                                                                    <button  name="previous" type="button" class="previous_btn btn btn-secondary mr-sm-1 mb-1 mb-sm-0"><i class="fas fa-arrow-left"></i> Anterior</button>
                                                                    <button  name="next" type="button" class="next_btn btn btn-primary mr-sm-1 mb-1 mb-sm-0">Siguiente <i class="fas fa-arrow-right"></i></button>
                                                                </fieldset>
                                                                <fieldset>
                                                                    <div class="form-card">
                                                                        <div class="row">
                                                                            <div class="col-7">
                                                                                <h2 class="fs-title" >Ingrese el título del tema</h2>
                                                                            </div>
                                                                            <div class="col-5">
                                                                                <h2 class="steps">Paso 4 - 4</h2>
                                                                            </div>
                                                                        </div> 
                                                                        <div class="row">
                                                                            <div class="col-12">
                                                                                <input type="text" class="form-control" v-model="tema">
                                                                            </div>    
                                                                        </div>

                                                                        <div class="row" style="margin-top: 30px">
                                                                            <div class="col-12">
                                                                                <h2 class="fs-title" v-if="tipo_contenido=='normal'">Ingresa el enunciado</h2>
                                                                                <h2 class="fs-title" v-if="tipo_contenido=='metafacto'">Selecciona la imagen que desea cargar</h2>
                                                                                <h2 class="fs-title" v-if="tipo_contenido=='video'">Ingresa el contenido y selecciona el video que desea cargar</h2>
                                                                            </div>
                                                                        </div>
                                                                        <br>
                                                                        <div v-if="tipo_contenido=='normal' || tipo_contenido=='video'">
                                                                            <QuillEditor v-model:content="contenido_html" contentType="html" style="height: 300px;" theme="snow" toolbar="full" />
                                                                            <br>
                                                                            <br>
                                                                        </div>
                                                                        <div v-if="tipo_contenido=='metafacto'">
                                                                            <form style="display: flex; align-items: center; justify-content: center;" @click="openFileInput" action="#" class="dropzone dropzone-area" id="dpz-single-file">
                                                                                <input type="file" accept="image/*" ref="fileInput" style="display: none" @change="handleFileChange" />
                                                                                <div v-if="!selectedImage" style="display: flex; align-items: center; justify-content: center; flex-direction: column; width: 70%; height: 400px; text-align: center">
                                                                                    <img src="/img/upload_icon.png" width="150" height="135" alt="">
                                                                                    <h3><strong>Cargar Imagen</strong></h3>
                                                                                </div>
                                                                                <div v-if="selectedImage" style="display: flex; align-items: center; justify-content: center; width: 70%; height: 400px; text-align: center">
                                                                                    <img style="width: 80%; max-height: 100%;" :src="selectedImage" alt="Imagen cargada" />
                                                                                    <div class="btn_eliminar"><i @click="eliminarImagen" style="color: white" class="fas fa-trash fa-3x"></i></div>
                                                                                </div>
                                                                            </form>
                                                                        </div>
                                                                        <div v-if="tipo_contenido=='video'">
                                                                            <form style="display: flex; align-items: center; justify-content: center;" @click="openFileInputVideo" action="#" class="dropzone dropzone-area" id="dpz-single-file">
                                                                                <input accept="video/*" type="file" ref="fileInputVideo" style="display: none" @change="handleFileChangeVideo" />
                                                                                <div v-if="!selectedVideo" style="display: flex; align-items: center; justify-content: center; flex-direction: column; width: 70%; height: 400px; text-align: center">
                                                                                    <img src="/img/upload_icon2.png" width="150" height="135" alt="">
                                                                                    <h3><strong>Cargar Video</strong></h3>
                                                                                </div>
                                                                                <div v-if="selectedVideo" style="display: flex; align-items: center; justify-content: center; width: 70%; height: 400px; text-align: center">
                                                                                    <video style="width: 71%; height: 90%;" controls>
                                                                                        <source :src="selectedVideo" type="video/mp4" />
                                                                                        Tu navegador no admite la reproducción de video.
                                                                                    </video>
                                                                                    <div class="btn_eliminar"><i @click="eliminarVideo" style="color: white" class="fas fa-trash fa-3x"></i></div>
                                                                                </div>
                                                                            </form>
                                                                        </div>
                                                                    </div>
                                                                    <br>
                                                                    <button  name="previous" type="button" class="previous_btn btn btn-secondary mr-sm-1 mb-1 mb-sm-0"><i class="fas fa-arrow-left"></i> Anterior</button>
                                                                    <button v-if="editable" name="next" @click.prevent="guardarDatosContenido" type="button" class="save btn btn-primary mr-sm-1 mb-1 mb-sm-0">Guardar <i class="fas fa-save"></i></button>
                                                                    <button style="width: 150px !important" v-if="!editable" name="next" @click.prevent="goBack" type="button" class="save btn btn-warning mr-sm-1 mb-1 mb-sm-0">Volver a la lista <i class="fas fa-undo"></i></button>
                                                                </fieldset>
                                                            </form>
                                                        </div>
                                                    </div>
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
</template>
<script src="./editarContenido.script.js"></script>
<style src="./editarContenido.css"></style>
