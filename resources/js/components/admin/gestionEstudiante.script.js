import * as adminService from "../../services/admin";
import AvatarModal from './AvatarModal.vue';

export default {
    components: { AvatarModal },
    data() {
        return {
            datosRegistro: {
                nombre: "",
                sexo: "",
                grado: "",
                grupo: "",
                jornada: "",
                correo: "",
                password: "",
                imagen: "avatars/default.png",
                tipo_registro: "estudiante",
            },
           loading: false,
           estudiantes: [],
           estudiantesFiltrados: [],
           filtro: "todos",
           datosEditar: {},
        };
    },
    mounted() {
        this.listarEstudiantes();
        document.title = 'Gestión estudiantes - BiblioPED';
    },
    methods: {
        dataTables() {
            $("#users-list-datatable").DataTable({
                language: {
                    "decimal": "",
                    "emptyTable": "No hay información",
                    "info": "Mostrando _START_ a _END_ de _TOTAL_ Entradas",
                    "infoEmpty": "Mostrando 0 to 0 of 0 Entradas",
                    "infoFiltered": "(Filtrado de _MAX_ total entradas)",
                    "infoPostFix": "",
                    "thousands": ",",
                    "lengthMenu": "Mostrar _MENU_ Entradas",
                    "loadingRecords": "Cargando...",
                    "processing": "Procesando...",
                    "search": "Buscar:",
                    "zeroRecords": "Sin resultados encontrados",
                    "paginate": {
                        "first": "Primero",
                        "last": "Ultimo",
                        "next": "Siguiente",
                        "previous": "Anterior"
                    }
                },
                'columnDefs': [{
                    "orderable": false,
                    "targets": [7]
                }]
            });
        },
        async registro_estudiante(){
            this.loading = true;
            try {
                if(this.datosRegistro.nombre != "" && this.datosRegistro.sexo != "" && this.datosRegistro.grado != "" && this.datosRegistro.grupo != "" && this.datosRegistro.jornada != "" && this.datosRegistro.correo != "" && this.datosRegistro.password != ""){
                    await adminService.registro_estudiante(this.datosRegistro).then(respuesta => {
                        var respuesta_ok = respuesta.data;
                        if(respuesta_ok[1] == 1){
                            toastr.success(respuesta_ok[0]);
                            $('#modalRegistroEstudiante').modal('hide');
                            this.listarEstudiantes();
                        }else{
                            toastr.error(respuesta_ok[0]);
                        }
                    });
                }else{
                    toastr.warning("Todos los campos son obligatorios");
                }
            } catch (error) {
                this.loading = false; // el aviso del error lo muestra http_services.js
            }
        },
        async editar_estudiante(){
            if(this.datosEditar.nombre != "" && this.datosEditar.sexo != "" && this.datosEditar.grado != "" && this.datosEditar.grupo != "" && this.datosEditar.jornada != "" && this.datosEditar.correo != "" && this.datosEditar.password != ""){
                this.datosEditar._id = this.datosEditar._id.$oid;
                await adminService.editar_estudiante(this.datosEditar).then(respuesta => {
                    var respuesta_ok = respuesta.data;
                    if(respuesta_ok[1] == 1){
                        toastr.success(respuesta_ok[0]);
                        $('#modalEditarEstudiante').modal('hide');
                    }else{
                        toastr.error(respuesta_ok[0]);
                    }
                });
            }else{
                toastr.warning("Todos los campos son obligatorios");
            }
        },
        listarEstudiantes: async function () {
            this.loading = true;
            try {
                await adminService.listarEstudiantes().then(respuesta => {
                    this.estudiantesFiltrados = respuesta.data;
                    this.estudiantes = respuesta.data;
                    this.loading = false;
                    $('#users-list-datatable').DataTable().destroy();
                    setTimeout(() => {
                        this.dataTables();
                    }, 200);
                });
            } catch (error) {
                this.loading = false; // el aviso del error lo muestra http_services.js
            }
        },
        filtrarDatos(){
            if (this.filtro == 'todos') {
                this.estudiantesFiltrados =  this.estudiantes;
            } else {
                this.estudiantesFiltrados = this.estudiantes.filter(item => item.estado == this.filtro);
            }

            $('#users-list-datatable').DataTable().destroy();
            setTimeout(() => {
                this.dataTables();
            }, 200);
        },
        asignarURL2(url){
            var url_nueva = url;
            $('#modal_avatar2').modal('hide');
            $("#imagen_avatar2").attr("src", url_nueva);
            this.datosRegistro.imagen = url;
        }
    },
};
