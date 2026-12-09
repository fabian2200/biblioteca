import * as comunidadService from "../../services/comunidad";
import EmojiPicker from 'vue3-emoji-picker'
import 'vue3-emoji-picker/css'
import * as usuarioService from "../../services/usuario";
import Swal from 'sweetalert2';
import ImagenZoomModal from './ImagenZoomModal.vue';
import { suscribirNovedades } from '../../services/novedades';
import ComentarioEditModal from './ComentarioEditModal.vue';
import * as adminService from "../../services/admin";

import comunidadComentarios from '../../mixins/comunidadComentarios';


export default {
    mixins: [comunidadComentarios],
    components: {
        EmojiPicker,
        ImagenZoomModal,
        ComentarioEditModal
    },
    data() {
        return {
            detallePublicacion: '',
            selectedImage: null,
            imageFile: null,
            pixelesDesplazados: 0,
            datos: [],
            loading: true,
            indexComentario: 0,
            selectedPosted: null,
            datosLogin: null,
            publiSeleccionada: null,
            indexpubliSeleccionada: null,
            colores: [
                '#FFD1DC',
                '#FFCBA4',
                '#E6E6FA',
                '#cce5ff',
                '#b0f2c2',
                '#84b6f4',
                '#fdfd96',
                '#95b8f6',
                '#f79ae5'
            ],
            usuariosComunidad: [],
            publicacionEditar: null,
            detallePublicacionEditar: '',
            selectedImageEditar: null,
            imageFileEditar: null,
            cancelarNovedades: null,
            desmontado: false,
            pagina_comentarios: 0,
            numero_post: 0,
            nuevas_publicaciones: false,
            actividad_nueva: false,
            baseActividad: null,
            numero_nuevas_publicaciones: 0,
            padreComentarioResponder: 0,
            comentarioResponder: {
                usuario: {
                    nombre: ""
                }
            },
            responderActivo: false,
            comentarioSeleccionado: null,
            tipoeditarComentario: null,
            idPublicacionEditarComentario: null,
            comentarioDesdeModal: false,
            rutaSeleccionada: "",
            infoColegio: null,
        }
    },
    mounted() {
        this.loading = true;
        this.verificarLogin();
        this.infoColegioFunction();
        this.obtenerNumeroPublicaciones();
        if (window.innerWidth > 450) {
            window.addEventListener("scroll", this.actualizarPixelesDesplazados);
        }
        this.misDatos();
        this.listarUsuariosComunidad();
        // Aviso de «nuevas publicaciones» cuando cambia el total en el servidor (SSE o sondeo adaptativo), no cada 20 s.
        suscribirNovedades({}, (resumen) => this.alCambiarNovedades(resumen)).then(cancelar => {
            if (this.desmontado) cancelar(); else this.cancelarNovedades = cancelar;
        });
    },
    beforeUnmount() {
        this.desmontado = true;
        if (this.cancelarNovedades) this.cancelarNovedades();
        window.removeEventListener("scroll", this.actualizarPixelesDesplazados);
    },
    methods: {
        misDatos: async function () {
            await usuarioService.misDatos().then(respuesta => {
                this.datosLogin = respuesta.data;
                this.listarPublicaciones();
            });
        },
        async verificarLogin(){
            var navigate = this.$router;
            await usuarioService.verificarLogin().then(respuesta => {
                if(respuesta.data == 0){
                    navigate.push({ name: 'paginaBusqueda'})
                }
            });
        },
        async infoColegioFunction(){
            await adminService.infoColegio().then(respuesta => {
                this.infoColegio = respuesta.data;
            });
        },
        openFileInputPublicacion() {
            this.$refs.fileInputPublicacion.click();
        },
        handleFileChangePublicacion(event) {
            const file = event.target.files[0];
            this.imageFile = event.target.files[0];
            if (file) {
                this.selectedImage = URL.createObjectURL(file);
            }
        },
        eliminarImagenPublicacion() {
            this.selectedImage = null;
        },
        async guardarPublicacion() {
            const formData = new FormData();
            formData.append('detalle', this.detallePublicacion);
            formData.append('imagen', this.imageFile);

            if (this.detallePublicacion != "") {
                const response = await comunidadService.guardarPublicacion(formData);
                const respuesta_ok = response.data;
                if (respuesta_ok[1] === 1) {
                    toastr.success(respuesta_ok[0]);
                    this.scrollToTop();
                    this.listarUsuariosComunidad();
                } else {
                    toastr.error(respuesta_ok[0]);
                }

                this.detallePublicacion = '';
                this.selectedImage = null;
                this.imageFile = null;
                $("#modalNewPublicacion").modal('hide');
            } else {
                toastr.error('¡El campo detalle de la publicación es obligatorio!');
            }
        },
        actualizarPixelesDesplazados() {
            this.pixelesDesplazados = window.scrollY;
            if (this.pixelesDesplazados >= 461) {
                $('#miembros').css({
                    'position': 'fixed',
                    'top': '11%',
                    'height': '545px',
                    'width': '400px',
                    'left': '80px',
                });

                $('#boton_arriba').css({
                    'position': 'fixed',
                    'bottom': '71px',
                    'right': '12px',
                    'border-radius': '50%',
                    'height': '58px',
                    'width': '58px',
                    'display': 'block',
                });
            } else {
                $('#miembros').css({
                    'position': 'absolute',
                    'top': '472px',
                    'height': '545px',
                    'width': '400px',
                    'left': '25px',
                });

                $('#boton_arriba').css({
                    'display': 'none'
                });
            }

            if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight) {
                this.listarPublicaciones2();
            }
        },
        async listarPublicaciones() {
            this.pagina_comentarios = 1;
            await comunidadService.listarPublicaciones(this.pagina_comentarios).then(respuesta => {
                this.datos = respuesta.data;
                this.loading = false;
            });
        },
        async listarPublicaciones2() {
            this.pagina_comentarios += 1;
            await comunidadService.listarPublicaciones(this.pagina_comentarios).then(respuesta => {
                if(this.pagina_comentarios == 1){
                    this.datos = respuesta.data;
                }else{
                    respuesta.data.forEach(element => {
                        this.datos.push(element);
                    });
                }

                if(respuesta.data.length == 0){
                    this.pagina_comentarios -= 1;
                }
            });
        },
        async listarPublicaciones3() {
            this.obtenerNumeroPublicaciones();
            this.nuevas_publicaciones = false;
            this.actividad_nueva = false;
            this.pagina_comentarios = 1;
            await comunidadService.listarPublicaciones(this.pagina_comentarios).then(respuesta => {
                this.datos = respuesta.data;
            });
        },
        onSelectEmoji(emoji) {
            var valorExistente = $("#inputComentario" + this.indexComentario).val();
            var nuevoValor = valorExistente + " " + emoji.i;
            $("#inputComentario" + this.indexComentario).val(nuevoValor);
        },
        mostrarEmojis(index) {
            this.indexComentario = index;
            var miDiv = $("#EmojiPicker" + index);
            if (miDiv.css("display") === "none") {
                miDiv.css("display", "block");
            } else {
                miDiv.css("display", "none");
            }
        },
        async listarUsuariosComunidad() {
            await comunidadService.listarUsuariosComunidad().then(respuesta => {
                this.usuariosComunidad = respuesta.data;
                this.loading = false;
            });
        },
        verModalEditar(item){
            this.publicacionEditar = item;
            this.detallePublicacionEditar = item.detalle;

            if(item.imagen != "" ){
                this.selectedImageEditar = "/imagenes_comunidad/"+item.imagen;

                const rutaArchivo = item.imagen;

                fetch('/imagenes_comunidad/' + rutaArchivo)
                .then(response => response.blob())
                .then(blob => {
                    const archivo = new File([blob], item.imagen, { type: 'image/png' });
                    return archivo;
                })
                .then(archivo => {
                    this.imageFileEditar = archivo;
                })
                .catch(error => {
                    this.loading = false; // el aviso del error lo muestra http_services.js
                });

            }
        },
        openFileInputPublicacionEditar() {
            this.$refs.fileInputPublicacionEditar.click();
        },
        handleFileChangePublicacionEditar(event) {
            const file = event.target.files[0];
            this.imageFileEditar = event.target.files[0];
            if (file) {
                this.selectedImageEditar = URL.createObjectURL(file);
            }
        },
        eliminarImagenPublicacionEditar() {
            this.selectedImageEditar = null;
            this.imageFileEditar = null;
        },
        async editarPublicacion() {
            const formData = new FormData();
            formData.append('id_publicacion', this.publicacionEditar._id.$oid);
            formData.append('detalle', this.detallePublicacionEditar);
            formData.append('imagen', this.imageFileEditar);

            if (this.detallePublicacionEditar != "") {
                const response = await comunidadService.editarPublicacion(formData);
                const respuesta_ok = response.data;
                if (respuesta_ok[1] === 1) {
                    toastr.success(respuesta_ok[0]);
                    const indiceObjeto = this.datos.findIndex(item => item._id.$oid === this.publicacionEditar._id.$oid);
                    comunidadService.infoPost(this.publicacionEditar._id.$oid).then(respuesta => {
                        this.datos[indiceObjeto] = respuesta.data;
                    });
                } else {
                    toastr.error(respuesta_ok[0]);
                }

                this.detallePublicacion = '';
                this.selectedImage = null;
                this.imageFile = null;
                $("#modalEditarPublicacion").modal('hide');
            } else {
                toastr.error('¡El campo detalle de la publicación es obligatorio!');
            }
        },
        eliminarPostPreguntar(id) {
            Swal.fire({
                title: '¿Estas seguro de eliminar esta publicación?',
                text: "¡No podrás revertir esto!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: '¡Sí, borrar!',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    this.EliminarPost(id);
                }
            })
        },
        async EliminarPost(id_publicacion){
            await comunidadService.EliminarPost(id_publicacion).then(respuesta => {
                var respuesta_ok = respuesta.data;
                if (respuesta_ok[1] == 1) {
                    toastr.success(respuesta_ok[0]);
                    this.scrollToTop();
                    this.listarUsuariosComunidad();
                } else {
                    toastr.error(respuesta_ok[0]);
                }
            });
        },
        async meGustaPost(id_publicacion){
            var datos = {
                id_usuario: this.datosLogin._id.$oid,
                id_publicacion: id_publicacion
            }
            await comunidadService.meGustaPost(datos).then(respuesta => {
                var respuesta_ok = respuesta.data;
                if (respuesta_ok[1] == 1) {
                    const indiceObjeto = this.datos.findIndex(item => item._id.$oid === id_publicacion);
                    comunidadService.infoPost(id_publicacion).then(respuesta => {
                        this.datos[indiceObjeto] = respuesta.data;
                    });
                } else {
                    toastr.error(respuesta_ok[0]);
                }
            });
        },
        mostrarDivMegusta(index){
            var div = document.getElementById('divmegusta'+index);
            div.style.display = 'block';
        },
        ocultarDivMegusta(index){
            var div = document.getElementById('divmegusta'+index);
            div.style.display = 'none';
        },
        async likeComentario(id_publicacion, id_comentario){
            var datos = {
                id_publicacion: id_publicacion,
                id_comentario: id_comentario
            }

            await comunidadService.meGustaComentario(datos).then(respuesta => {
                var respuesta_ok = respuesta.data;
                if (respuesta_ok[1] == 1) {
                    const indiceObjeto = this.datos.findIndex(item => item._id.$oid === id_publicacion);
                    comunidadService.infoPost(id_publicacion).then(respuesta => {
                        this.datos[indiceObjeto] = respuesta.data;
                        if (this.indexpubliSeleccionada != null) {
                            this.publiSeleccionada = respuesta.data;
                        }
                    });
                } else {
                    toastr.error(respuesta_ok[0]);
                }
            });
        },
        async infoPost(){
            await comunidadService.infoPost(this.selectedPosted).then(respuesta => {
                this.datos[this.indexComentario] = respuesta.data;
            });
        },
        async obtenerNumeroPublicaciones(){
            await comunidadService.obtenerNumeroPublicaciones(this.selectedPosted).then(respuesta => {
                this.numero_post = respuesta.data;
            });
        },
        /** Con cada cambio del resumen: avisa de publicaciones nuevas y, si solo hay comentarios o respuestas de otros, de actividad nueva (sin recargar sola: se perdería lo que se está escribiendo). */
        alCambiarNovedades(resumen) {
            this.verificarNuevasPublicaciones();
            const actividad = resumen && typeof resumen.actividad === 'number' ? resumen.actividad : null;
            if (actividad !== null && this.baseActividad !== null && actividad !== this.baseActividad) {
                this.actividad_nueva = true;
            }
            if (actividad !== null) this.baseActividad = actividad;
        },
        async verificarNuevasPublicaciones(){
            await comunidadService.obtenerNumeroPublicaciones(this.selectedPosted).then(respuesta => {
                var numero_publicacioens_server = respuesta.data;
                if(numero_publicacioens_server > this.numero_post){
                    this.nuevas_publicaciones = true;
                    this.numero_nuevas_publicaciones = numero_publicacioens_server - this.numero_post; 
                }
            });
        },
        scrollToTop() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth',
                duration: 1000
            });

            setTimeout(()=>{
                this.listarPublicaciones3();
            }, 1010);
        },
        verImagenZoom(rutaSeleccionada) {
            this.rutaSeleccionada = rutaSeleccionada;
            $("#modImagenZoom").modal("show");
        },
        async descargarImagenZoom() {
            const link = document.createElement('a');
            link.href = this.rutaSeleccionada;
            link.download = "image.png";
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        },
    }
};
