
import { QuillEditor } from '@vueup/vue-quill'
import '@vueup/vue-quill/dist/vue-quill.snow.css';
import * as adminService from "../../services/admin";
import SkeletonTabla from '../skeleton/skeletonTabla.vue';
import editarContenidoTipos from '../../mixins/editarContenidoTipos';

export default {
    mixins: [editarContenidoTipos],
    components: {
        QuillEditor,
        SkeletonTabla
    },
    data(){
        return {
            grados: [1,2,3,4,5,6,7,8,9,10,11],
            grados_modulo_e: [3,5,7,9,11],
            asignaturas: [
                {
                    nombre: 'LENGUAJE',
                    imagen: 'lenguaje.png'
                },
                {
                    nombre: 'MATEMÁTICAS',
                    imagen: 'matematicas.png'
                },
                {
                    nombre: 'EDUCACIÓN AMBIENTAL',
                    imagen: 'educacion_ambiental.png'
                },
                {
                    nombre: 'CÁTEDRA DE LA PAZ',
                    imagen: 'catedra_paz.png'
                },
                {
                    nombre: 'EDUCACIÓN SEXUAL',
                    imagen: 'educacion_sexual.png'
                },
                {
                    nombre: 'QUÍMICA',
                    imagen: 'quimica.png'
                },
                {
                    nombre: 'BIOLOGÍA',
                    imagen: 'biologia.png'
                },
                {
                    nombre: 'INGLÉS',
                    imagen: 'ingles.png'
                },
                {
                    nombre: 'CONSTITUCIÓN POLÍTICA',
                    imagen: 'constitucion_politica.png'
                },
                {
                    nombre: 'SOCIALES',
                    imagen: 'sociales.png'
                },
                {
                    nombre: 'FILOSOFIA',
                    imagen: 'filosofia.png'
                },
                {
                    nombre: 'FÍSICA',
                    imagen: 'fisica.png'
                }
            ],
            modulos: [
                {
                    nombre: 'URBANIDAD, ÉTICA Y VALORES',
                    imagen: 'etica.png'
                },
                {
                    nombre: 'TECNOLOGÍA E INFORMÁTICA',
                    imagen: 'informatica.png'
                },
                {
                    nombre: 'RELIGION',
                    imagen: 'religion.png'
                },
                {
                    nombre: 'EMPRENDIMIENTO',
                    imagen: 'emprendimiento.png'
                }
            ],
            modulos_e: [
                { 
                    nombre:"CIENCIAS NATURALES",
                    imagen: 'cuencias_naturalez_me.png'
                },
                { 
                    nombre:"Competencia Ciudadana",
                    imagen: 'competencia_ciudadana_me.png'
                },  
                { 
                    nombre:"INGLÉS",
                    imagen: 'ingles_me.png'
                },
                { 
                    nombre:"LECTURA CRÍTICA",
                    imagen: 'lectura_critica_me.png'
                },
                { 
                    nombre:"LENGUAJE",
                    imagen: 'lenguaje_me.png'
                },
                { 
                    nombre:"MATEMATICAS",
                    imagen: 'matematicas_me.png'
                },
                { 
                    nombre:"COMPETENCIAS CIUDADANAS",
                    imagen: 'competencia_ciudadana_me.png'
                },
            ],
            selectedImage: null,
            selectedVideo: null,
            asignaturas_filtradas: [],
            tipo_subida: '',
            tipo_contenido: '',
            tipo_subida_anterior: '',
            tipo_contenido_anterior: '',
            asignatura: '',
            grado: '',
            tema: '',
            imageFile: null,
            videoFile: null,
            loading: false,
            contenido_html: '',
            oid: '',
            editable: true
        }
    },  
    mounted() {
        $(document).ready(function(){

            var current_fs, next_fs, previous_fs;
            var opacity;
            var paso_actual = 0;
        

            $(".next_btn").click(function(){
                paso_actual++;
                current_fs = $(this).parent();
                next_fs = $(this).parent().next();

                var li = $("#progressbar li").eq($("fieldset").index(next_fs));
                li.prevObject[paso_actual].classList.add("active");

                next_fs.show();
                current_fs.animate({opacity: 0}, {
                    step: function(now) {
                        opacity = 1 - now;
                        current_fs.css({
                            'display': 'none',
                            'position': 'relative'
                        });
                        next_fs.css({'opacity': opacity});
                    },
                    duration: 500
                });
            });

            $(".previous_btn").click(function(){
                current_fs = $(this).parent();
                previous_fs = $(this).parent().prev();

                var li = $("#progressbar li").eq($("fieldset").index(next_fs));
                li.prevObject[paso_actual].classList.remove("active");
                
                paso_actual--;

                previous_fs.show();

                current_fs.animate({opacity: 0}, {
                step: function(now) {
                    opacity = 1 - now;

                    current_fs.css({
                        'display': 'none',
                        'position': 'relative'
                    });
                    previous_fs.css({'opacity': opacity});
                },
                    duration: 500
                });
            });

            $(".submit").click(function(){
                return false;
            })

        });

        this.mostrarObjeto();

        document.title = 'Editar contenido - BiblioPED';
    },
    created() {
        document.title = "Registrar - Contenido";
    },
    methods: {
        mostrarObjeto() {
            const estado = window.history.state || {};
            if (!estado.objeto) {
                // recarga de la página: el objeto viaja solo en la navegación, se vuelve a la lista
                this.$router.replace('/lista-contenido');
                return;
            }
            const objetoSerializado = estado.objeto;
            this.editable = JSON.parse(estado.editable);
            const objetoDeserializado = JSON.parse(objetoSerializado);
            
            const radioAVerificar = document.querySelector('input[value="'+objetoDeserializado.tipo_contenido+'"]');
            radioAVerificar.checked = true;
            radioAVerificar.parentElement.classList.remove('card_radio');
            radioAVerificar.parentElement.classList.add('card_radio_active');

            this.tipo_subida = objetoDeserializado.tipo_contenido;
            this.tipo_subida_anterior = objetoDeserializado.tipo_contenido;

            if(this.tipo_subida == "asignatura"){
                this.asignaturas_filtradas = this.asignaturas;
            }else{
                if(this.tipo_subida == "modulo transversal"){
                    this.asignaturas_filtradas = this.modulos;
                }else{
                    this.asignaturas_filtradas = this.modulos_e;
                    this.select_radio_1('r3', 'card3');
                }
            }


            const radioAVerificar2 = document.querySelector('input[value="'+objetoDeserializado.tipo_multimedia+'"]');
            radioAVerificar2.checked = true;
            radioAVerificar2.parentElement.classList.remove('card_radio');
            radioAVerificar2.parentElement.classList.add('card_radio_active');

            this.tipo_contenido = objetoDeserializado.tipo_multimedia;
            this.tipo_contenido_anterior = objetoDeserializado.tipo_multimedia
            this.asignatura = objetoDeserializado.asignatura;
            this.grado = objetoDeserializado.grado;
            

            if(this.tipo_contenido == "video" || this.tipo_contenido == "normal"){
                this.contenido_html  = objetoDeserializado.cont_documento;
            }

            if(this.tipo_contenido == "normal" ){
                this.tema = objetoDeserializado.titulo;
            }

            if(this.tipo_contenido == "video" ){
                this.selectedVideo = "/videos/"+objetoDeserializado.ruta;
                this.tema = objetoDeserializado.tema;

                const rutaArchivo = objetoDeserializado.ruta;

                fetch('/videos/' + rutaArchivo)
                .then(response => response.blob())
                .then(blob => {
                    const archivo = new File([blob], objetoDeserializado.ruta, { type: 'video/mp4' });
                    return archivo;
                })
                .then(archivo => {
                    this.videoFile = archivo;
                })
                .catch(error => {
                    this.loading = false; // el aviso del error lo muestra http_services.js
                });

            }

            if(this.tipo_contenido == "metafacto" ){
                this.selectedImage = "/metafactos/"+objetoDeserializado.ruta;
                this.tema = objetoDeserializado.tema;

                const rutaArchivo = objetoDeserializado.ruta;

                fetch('/metafactos/' + rutaArchivo)
                .then(response => response.blob())
                .then(blob => {
                    const archivo = new File([blob], objetoDeserializado.ruta, { type: 'image/jpg' });
                    return archivo;
                })
                .then(archivo => {
                    this.imageFile = archivo;
                })
                .catch(error => {
                    this.loading = false; // el aviso del error lo muestra http_services.js
                });

            }

            this.oid = objetoDeserializado._id.$oid;
        },
        goBack() {
            this.$router.go(-1);
        },
        openFileInput() {
            this.$refs.fileInput.click();
        },
        handleFileChange(event) {
            const file = event.target.files[0];
            this.imageFile = event.target.files[0];
            if (file) {
                this.selectedImage = URL.createObjectURL(file);
            }
        },
        eliminarImagen(){
            this.selectedImage = null;
        },
        openFileInputVideo() {
            this.$refs.fileInputVideo.click();
        },
        handleFileChangeVideo(event) {
            const file = event.target.files[0];
            this.videoFile = event.target.files[0];
            if (file) {
                this.selectedVideo = URL.createObjectURL(file);
            }
        },
        eliminarVideo(){
            this.selectedVideo = null;
        },
        async guardarDatosContenido() {
            var navigate = this.$router;
            const formData = new FormData();
            formData.append('tipo_subida', this.tipo_subida);
            formData.append('tipo_contenido', this.tipo_contenido);
            formData.append('tipo_subida_anterior', this.tipo_subida_anterior);
            formData.append('tipo_contenido_anterior', this.tipo_contenido_anterior);
            formData.append('asignatura', this.asignatura);
            formData.append('grado', this.grado);
            formData.append('tema', this.tema);
            formData.append('oid', this.oid);

            switch (this.tipo_contenido) {
                case "normal":
                    formData.append('contenido', document.querySelector(".ql-editor").innerHTML);
                    break;
                case "metafacto":
                    formData.append('multimedia', this.imageFile);
                    break;
                case "video":+
                    formData.append('contenido', document.querySelector(".ql-editor").innerHTML);
                    formData.append('multimedia', this.videoFile);
                    break;
            }

            
            if(this.tipo_contenido != "" && this.tipo_subida != "" && this.grado != "" && this.tema != "" && this.asignatura != ""){
                var bandera = false;
                if(this.tipo_contenido == "normal" && document.querySelector(".ql-editor").innerHTML == ""){
                    bandera = true;
                }

                if(this.tipo_contenido == "metafacto" && this.imageFile == null){
                    bandera = true;
                }

                if(this.tipo_contenido == "video" && this.videoFile == null){
                    bandera = true;
                }
                
                if(!bandera){
                    this.loading = true;
                    try {
                        const response = await adminService.editarDatosContenido(formData);
                        const respuesta_ok = response.data;
                        if (respuesta_ok.estado === 1) {
                            toastr.success(respuesta_ok.mensaje);
                        } else {
                            toastr.error(respuesta_ok.mensaje);
                        }

                        this.loading = false;
                        setTimeout(() => {
                            navigate.push({ name: 'listaContenido' })
                        }, 1000)
                    } catch (error) {
                        toastr.error('Error al modificar los datos'+ error);
                        this.loading = false;
                    }
                }else{
                    toastr.error('¡Debe llenar todos los campos del paso 4!');
                }
            }else{
                toastr.error('¡Todos los campos son obligatorios!');
            }
        }
    },
    beforeUnmount() {
        if (this.selectedVideo) {
            URL.revokeObjectURL(this.selectedVideo);
        }
    },
};
