<template>
    <div class="modal fade text-left" id="modalEditarComentario" tabindex="-1" role="dialog" aria-labelledby="myModalLabel18" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document" v-if="comentario != null">
            <div class="modal-content">
                <div class="modal-header">
                    <div class="card-header" style="background-color: #a8dbc4; width: 100%">
                        <div class="media">
                            <div class="media-left mr-1">
                                <a href="#">
                                    <span class="avatar avatar-md avatar-busy"><img :src="'/'+comentario.usuario.imagen" alt="avatar"></span>
                                    <i></i>
                                </a>
                            </div>
                            <div class="media-body">
                                <h4 class="card-title"><a href="#">{{ comentario.usuario.nombre }} - <strong v-if="comentario.usuario.tipo_registro == 'estudiante'" style="color: #7d7d7d">{{ comentario.usuario.grado }}° grado</strong><strong v-if="comentario.usuario.tipo_registro == 'docente'" style="color: #7d7d7d">Docente</strong></a></h4>
                                <p class="card-subtitle text-muted mb-0 pt-1">
                                    <span class="font-small-3">{{ comentario.fecha }} {{ comentario.horas }}</span>
                                </p>
                            </div>
                        </div>
                    </div>
                    <button type="button" class="close btn_cerar_modal" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" style="max-height: 600px; overflow-y: auto; padding-bottom: 7px;">
                    <div class="card-content">
                        <div class="card-body">
                            <fieldset class="form-group position-relative has-icon-left mb-0">
                                <input v-model="comentario.comentarioTexto" id="inputComentario001" type="text" class="form-control" placeholder="Escribe tu comentario...">
                                <div style="top: 7px; left: 4px" class="form-control-position">
                                    <i @click="$emit('emojis', '001')" style="font-size: 1.6em; cursor: pointer" class="far fa-laugh-beam"></i>
                                </div>
                                <i v-if="tipo==2" @click="$emit('guardar-comentario')" class="comentar fas fa-paper-plane"></i>
                                <i v-if="tipo==1" @click="$emit('guardar-respuesta')" class="comentar fas fa-paper-plane"></i>
                            </fieldset>
                            <div :id="'EmojiPicker001'" style="position: relative; top: 14px; right: 0px; display: none">
                                <EmojiPicker 
                                    :disable-skin-tones="true"
                                    :native="true" 
                                    @select="$emit('emoji', $event)"
                                    :disable-sticky-group-names="true"
                                    :hide-search="true"
                                    :hide-group-icons="false"
                                    :disabled-groups="['activities', 'travel_places', 'objects', 'flags']"
                                />
                            </div>
                        </div>
                        <div class="modal-footer">
                        </div>
                    </div> 
                </div>
            </div>
        </div>
    </div>
</template>
<script>
import EmojiPicker from 'vue3-emoji-picker'
import 'vue3-emoji-picker/css'

export default {
    name: 'ComentarioEditModal',
    components: { EmojiPicker },
    props: { comentario: { type: Object, default: null }, tipo: { type: Number, default: 0 } },
    emits: ['emojis', 'emoji', 'guardar-comentario', 'guardar-respuesta']
}
</script>
