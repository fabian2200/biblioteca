
import * as usuarioService from "../../services/usuario";
import * as forosService from "../../services/foros";
import Swal from 'sweetalert2';
import SkeletonTabla from '../skeleton/skeletonTabla.vue';
import { QuillEditor } from '@vueup/vue-quill'
import '@vueup/vue-quill/dist/vue-quill.snow.css';
import { sanear } from '../../utils/sanear';

export default {
    components: {
        SkeletonTabla,
        QuillEditor
    },
    created() {
        document.title = 'Foros';
    },
    data() {
        return {
            foros: [],
            gradoSelectEdit: '',
            grupoSelectEdit: '',
            jornadaSelectEdit: '',
            estudiantesFiltradosForo: [],
            table: null,
            arrayEstudiantesCompartirForo: [],
            idForoEditar: "",
            loading: true,
            estudiantesUnForo: [],
            gradoSelect: "",
            grupoSelect: "",
            jornadaSelect: "",
            tituloForo: "",
            descripcionForo: "", 
            estudiantesFiltrados: [],
            arrayEstudiantesCompartir: [],
            idForoEditarInfo: "",
            tipoRegistroEditar: 1,
            foroEditar: {
                estudiantes: null,
                id_contenido: null,
                tipo_contenido: null,
                titulo: null,
                descripcion: null,
                ruta: null
            }
        };
    },
    mounted() {
        this.verificarLogin();
        this.getSessionData();
        document.title = 'Mis foros - BiblioPED';
    },
    methods: {
        goBack() {
            this.$router.go(-1);
        },
        async verificarLogin(){
            var navigate = this.$router;
            await usuarioService.verificarLogin().then(respuesta => {
                if(respuesta.data == 0){
                    navigate.push({ name: 'paginaBusqueda'})
                }
            });
        },
        async getSessionData() {
            await usuarioService.getSessionData().then(respuesta => {
                this.sessionData = respuesta.data;
                this.ListarForos();
            });
        },
        ListarForos: async function () {
            this.loading = true;
            await forosService.foros(this.sessionData.tipo_registro).then(respuesta => {
                this.foros = respuesta.data;
                $('#lista_foros').DataTable().destroy();
                setTimeout(()=>{
                    this.dataTables();
                }, 800)
            });
        },
        dataTables() {
            $("#lista_foros").DataTable({
                ordering: false,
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
            });

            setTimeout(()=>{
                this.loading = false;
            }, 300)
        },
        async filtrarEstudiantes(tipo) {
            if(tipo == 2){
                if(this.gradoSelectEdit != "" && this.grupoSelectEdit != "" && this.jornadaSelectEdit != ""){
                    await usuarioService.filtrarEstudiantes(this.gradoSelectEdit, this.grupoSelectEdit, this.jornadaSelectEdit).then(respuesta => {
                        this.estudiantesFiltradosForo = respuesta.data;
                        if(this.estudiantesFiltradosForo.length == 0){
                            toastr.warning("¡No hay estudiantes para los filtros seleccionados!");
                        }else{
                            $('#estudiantes_filtrados_foro').DataTable().clear().draw();
                            $('#estudiantes_filtrados_foro').DataTable().destroy();
                            setTimeout(() => {
                                this.dataTablesA("#estudiantes_filtrados_foro", "#select-all-foro");
                            }, 200);
                        }
                    });
                }else{
                    toastr.warning("¡Todos los campos son obligatorios!");
                }  
            }else{
                if(this.gradoSelect != "" && this.grupoSelect != "" && this.jornadaSelect != ""){
                    await usuarioService.filtrarEstudiantes(this.gradoSelect, this.grupoSelect, this.jornadaSelect).then(respuesta => {
                        this.estudiantesFiltrados = respuesta.data;
                        if(this.estudiantesFiltrados.length == 0){
                            toastr.warning("¡No hay estudiantes para los filtros seleccionados!");
                        }else{
                            $('#estudiantes_filtrados_foro_crear').DataTable().clear().draw();
                            $('#estudiantes_filtrados_foro_crear').DataTable().destroy();
                            setTimeout(() => {
                                this.dataTablesA("#estudiantes_filtrados_foro_crear", "#select-all-foro-crear");
                            }, 200);
                        }
                    });
                }else{
                    toastr.warning("¡Todos los campos son obligatorios!");
                }  
            }
        },
        dataTablesA(id_tabla, id_check) {
            this.table = $(id_tabla).DataTable({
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
                columnDefs: [
                    {
                        orderable: false,
                        className: 'select-checkbox', 
                        targets: 0,
                    }
                ],
                select: {
                    style: 'multi',
                    selector: 'td:first-child',
                },
                order: [[1, 'asc']]
            });

            var tabla = this.table;

            $(id_check).on('click', function () {
                if (this.checked) {
                    tabla.rows().select();
                } else {
                    tabla.rows().deselect();
                }
            });
        },
        vaciarArray(){
            $("#modalForoEditar").modal('hide');
            this.estudiantesFiltradosForo = [];
            this.gradoSelectEdit = "";
            this.grupoSelectEdit = "";
            this.jornadaSelectEdit = "";
        },
        vaciarArray2(){
            $("#modalForoCrear").modal('hide');
            this.estudiantesFiltrados = [];
            this.gradoSelect = "";
            this.grupoSelect = "";
            this.jornadaSelect = "";
            this.tituloForo = "";
            this.descripcionForo = "";
            document.querySelector(".ql-editor").innerHTML = "";
        },
        async editarForo(){
            this.arrayEstudiantesCompartirForo = [];

            if(this.table != null){
                var selectedData = this.table.rows({ selected: true }).data().toArray();
                for (let index = 0; index < selectedData.length; index++) {
                    const element = selectedData[index];
                    var registro = this.estudiantesFiltradosForo.find((item) => item.nombre == element[1] && item.grupo == element[2] && item.grado == element[3] && item.jornada == element[4]);
                    if(registro != null) {
                        this.arrayEstudiantesCompartirForo.push({
                            id: registro._id.$oid,
                            nombre: registro.nombre
                        });
                    }
                }
            }

            var data = {
                ids: this.arrayEstudiantesCompartirForo,
                id_foro: this.idForoEditar
            }

            var tabla = this.table;

            if(this.arrayEstudiantesCompartirForo.length > 0) {
                await forosService.editarForo(data).then(respuesta => {
                    toastr.success([].concat(respuesta.data)[0]);
                    setTimeout(()=>{
                        tabla.rows().deselect();
                        this.vaciarArray('#modalForoEditar');
                        this.ListarForos();
                        this.loading = false;
                    }, 300)
                });
            }else{
                toastr.warning("¡Debe seleccionar al menos un estudiante!");
            }
        },
        async cambiarEstado(foro){
            Swal.fire({
                title: '¿Desea cambiar el estado del foro?',
                text: "Actualmente se encuentra en estado ("+foro.estado+")",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: '¡Sí, cambiar!',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    var id = foro._id.$oid;
                    var estado = foro.estado;
                    foro.estado = foro.estado == "Cerrado" ? "Abierto" : "Cerrado";
                    this.cambiar(id, estado);
                }
            })
            
            
        },
        async cambiar(id, estado){
            await forosService.cambiarEstadoForo(id, estado).then(respuesta => {
                toastr.success([].concat(respuesta.data)[0]);
            });
        },
        async crearForo(){
            this.arrayEstudiantesCompartir = [];

            if(this.table != null){
                var selectedData = this.table.rows({ selected: true }).data().toArray();
                for (let index = 0; index < selectedData.length; index++) {
                    const element = selectedData[index];
                    var registro = this.estudiantesFiltrados.find((item) => item.nombre == element[1] && item.grupo == element[2] && item.grado == element[3] && item.jornada == element[4]);
                    if(registro != null) {
                        this.arrayEstudiantesCompartir.push(registro._id.$oid);
                    }
                }
            }

            this.descripcionForo = document.querySelector(".ql-editor").innerHTML;

            if(this.tipoRegistroEditar == 1){
                var data = {
                    ids: this.arrayEstudiantesCompartir,
                    id_contenido: null,
                    tipo_contenido: null,
                    titulo: this.tituloForo,
                    descripcion: this.descripcionForo,
                    ruta: null
                }

                var tabla = this.table;

                if(this.arrayEstudiantesCompartir.length > 0 && this.tituloForo != "" && this.descripcionForo != "") {
                    await usuarioService.crearForo(data).then(respuesta => {
                        this.vaciarArray2();
                        toastr.success([].concat(respuesta.data)[0]);
                        setTimeout(()=>{
                            this.ListarForos();
                            tabla.rows().deselect();
                        }, 300)
                    });
                }else{
                    toastr.warning("¡Todos los datos son obligatorios!");
                }
            }else{

                this.foroEditar.estudiantes = this.arrayEstudiantesCompartir;
                this.foroEditar.titulo = this.tituloForo;
                this.foroEditar.descripcion = this.descripcionForo;

                var data2 = {
                    "info_foro": this.foroEditar,
                    "id_foro_editar": this.idForoEditarInfo
                };

                var tabla = this.table;

                if(this.arrayEstudiantesCompartir.length > 0 && this.tituloForo != "" && this.descripcionForo != "") {
                    await forosService.editarInfoForo(data2).then(respuesta => {
                        this.vaciarArray2();
                        this.ListarForos();
                        toastr.success([].concat(respuesta.data)[0]);
                        setTimeout(()=>{
                            tabla.rows().deselect();
                        }, 300)
                    });
                }else{
                    toastr.warning("¡Todos los datos son obligatorios!");
                }
            }
        },
        abrirEditarInfoForo(foro){
            this.idForoEditarInfo = foro._id.$oid;
            this.tipoRegistroEditar = 2;
            $("#modalForoCrear").modal('show');
            this.tituloForo = foro.titulo;
            document.querySelector(".ql-editor").innerHTML = sanear(foro.descripcion);

            this.estudiantesFiltrados = foro.lista_estudiantes;

            this.foroEditar.id_contenido = foro.id_contenido;
            this.foroEditar.ruta = foro.ruta;
            this.foroEditar.tipo_contenido = foro.tipo_contenido;

            $('#estudiantes_filtrados_foro_crear').DataTable().clear().draw();
            $('#estudiantes_filtrados_foro_crear').DataTable().destroy();

            setTimeout(()=>{
                this.dataTablesA("#estudiantes_filtrados_foro_crear", "#select-all-foro-crear");
                setTimeout(()=>{
                    var tabla = this.table;
                    tabla.rows().select();
                }, 200)
            }, 500)
        },
    }
}
