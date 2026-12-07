<template>
        <div class="modal fade text-left" id="modal_avatar2" tabindex="-1" role="dialog"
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
                                    <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" @click="$emit('elegir', 'avatars/1.png')"
                                            src="avatars/1.png" alt="1.png"></div>
                                    <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" @click="$emit('elegir', 'avatars/2.png')"
                                            src="avatars/2.png" alt="1.png"></div>
                                    <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" @click="$emit('elegir', 'avatars/3.png')"
                                            src="avatars/3.png" alt="1.png"></div>
                                    <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" @click="$emit('elegir', 'avatars/4.png')"
                                            src="avatars/4.png" alt="1.png"></div>
                                </div>
                                <div class="row">
                                    <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" @click="$emit('elegir', 'avatars/5.png')"
                                            src="avatars/5.png" alt="1.png"></div>
                                    <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" @click="$emit('elegir', 'avatars/6.png')"
                                            src="avatars/6.png" alt="1.png"></div>
                                    <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" @click="$emit('elegir', 'avatars/7.png')"
                                            src="avatars/7.png" alt="1.png"></div>
                                    <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" @click="$emit('elegir', 'avatars/8.png')"
                                            src="avatars/8.png" alt="1.png"></div>
                                </div>
                                <div class="row">
                                    <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button" @click="$emit('elegir', 'avatars/9.png')"
                                            src="avatars/9.png" alt="1.png"></div>
                                    <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button"
                                            @click="$emit('elegir', 'avatars/10.png')" src="avatars/10.png"
                                            alt="1.png"></div>
                                    <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button"
                                            @click="$emit('elegir', 'avatars/11.png')" src="avatars/11.png"
                                            alt="1.png"></div>
                                    <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button"
                                            @click="$emit('elegir', 'avatars/12.png')" src="avatars/12.png"
                                            alt="1.png"></div>
                                </div>
                                <div class="row">
                                    <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button"
                                            @click="$emit('elegir', 'avatars/13.png')" src="avatars/13.png"
                                            alt="1.png"></div>
                                    <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button"
                                            @click="$emit('elegir', 'avatars/14.png')" src="avatars/14.png"
                                            alt="1.png"></div>
                                    <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button"
                                            @click="$emit('elegir', 'avatars/15.png')" src="avatars/15.png"
                                            alt="1.png"></div>
                                    <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button"
                                            @click="$emit('elegir', 'avatars/16.png')" src="avatars/16.png"
                                            alt="1.png"></div>
                                </div>
                                <div class="row">
                                    <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button"
                                            @click="$emit('elegir', 'avatars/17.png')" src="avatars/17.png"
                                            alt="1.png"></div>
                                    <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button"
                                            @click="$emit('elegir', 'avatars/18.png')" src="avatars/18.png"
                                            alt="1.png"></div>
                                    <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button"
                                            @click="$emit('elegir', 'avatars/19.png')" src="avatars/19.png"
                                            alt="1.png"></div>
                                    <div class="col-3"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button"
                                            @click="$emit('elegir', 'avatars/20.png')" src="avatars/20.png"
                                            alt="1.png"></div>
                                </div>
                            </div>
                            <div class="tab-pane" id="tab2" role="tabpanel" aria-labelledby="base-tab2">
                                <div class="row">
                                    <div class="col-4 colavatar"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button"
                                            @click="$emit('elegir', 'avatars/21.png')" src="avatars/21.png"
                                            alt="1.png"></div>
                                    <div class="col-4 colavatar"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button"
                                            @click="$emit('elegir', 'avatars/22.png')" src="avatars/22.png"
                                            alt="1.png"></div>
                                    <div class="col-4 colavatar"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button"
                                            @click="$emit('elegir', 'avatars/23.png')" src="avatars/23.png"
                                            alt="1.png"></div>
                                </div>
                                <div class="row">
                                    <div class="col-4 colavatar"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button"
                                            @click="$emit('elegir', 'avatars/24.png')" src="avatars/24.png"
                                            alt="1.png"></div>
                                    <div class="col-4 colavatar"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button"
                                            @click="$emit('elegir', 'avatars/25.png')" src="avatars/25.png"
                                            alt="1.png"></div>
                                    <div class="col-4 colavatar"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button"
                                            @click="$emit('elegir', 'avatars/26.png')" src="avatars/26.png"
                                            alt="1.png"></div>
                                </div>
                                <div class="row">
                                    <div class="col-4 colavatar"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button"
                                            @click="$emit('elegir', 'avatars/27.png')" src="avatars/27.png"
                                            alt="1.png"></div>
                                    <div class="col-4 colavatar"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button"
                                            @click="$emit('elegir', 'avatars/28.png')" src="avatars/28.png"
                                            alt="1.png"></div>
                                    <div class="col-4 colavatar"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button"
                                            @click="$emit('elegir', 'avatars/29.png')" src="avatars/29.png"
                                            alt="1.png"></div>
                                </div>
                                <div class="row">
                                    <div class="col-4 colavatar"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button"
                                            @click="$emit('elegir', 'avatars/30.png')" src="avatars/30.png"
                                            alt="1.png"></div>
                                    <div class="col-4 colavatar"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button"
                                            @click="$emit('elegir', 'avatars/31.png')" src="avatars/31.png"
                                            alt="1.png"></div>
                                    <div class="col-4 colavatar"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button"
                                            @click="$emit('elegir', 'avatars/32.png')" src="avatars/32.png"
                                            alt="1.png"></div>
                                </div>
                                <div class="row">
                                    <div class="col-4 colavatar"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button"
                                            @click="$emit('elegir', 'avatars/33.png')" src="avatars/33.png"
                                            alt="1.png"></div>
                                    <div class="col-4 colavatar"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button"
                                            @click="$emit('elegir', 'avatars/34.png')" src="avatars/34.png"
                                            alt="1.png"></div>
                                    <div class="col-4 colavatar"><img loading="lazy" class="img_avatar_sel" tabindex="0" role="button"
                                            @click="$emit('elegir', 'avatars/35.png')" src="avatars/35.png"
                                            alt="1.png"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
</template>
<script>
export default {
    name: 'AvatarModal',
    emits: ['elegir']
}
</script>
