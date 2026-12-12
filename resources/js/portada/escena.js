// Portada 3D de BiblioPED: pasillo de estanterías con intro de cámara. Se carga con import() solo en la portada.
// Texturas generadas en canvas (sin imágenes) y libros con InstancedMesh: ~200 mil triángulos, 1 llamada por variante.
import * as THREE from '../vendor/three/three.module.js';
import { progresoIntro, pixelRatio, tinteDe, mezclarColor, debeRenderizar } from './decidir.js';

const DURACION_INTRO = 2.6;

/**
 * @param {HTMLElement} padre  contenedor donde se inserta el canvas
 * @param {{modo:'estatica'|'intro'|'sin-intro', alEnfocar:(enfocado:boolean)=>void, adelantada?:boolean}} opc
 *   adelantada: la escena nace ya avanzada (búsqueda directa con ?q=): sin intro y con la cámara dentro.
 * @returns {{destruir:()=>void, saltar:()=>void, viajar:(dentro:boolean)=>void, ambiente:(tipo:string)=>void, reposo:(activo:boolean)=>void}}
 */
export function crearEscena(padre, { modo, alEnfocar, adelantada = false }) {
const R=new THREE.WebGLRenderer({antialias:true,powerPreference:'high-performance'});R.setPixelRatio(pixelRatio(devicePixelRatio));R.setSize(innerWidth,innerHeight,false);R.toneMapping=THREE.ACESFilmicToneMapping;R.toneMappingExposure=.92;padre.appendChild(R.domElement);
const S=new THREE.Scene();const FOG=0xf2e4c2;S.background=new THREE.Color(FOG);S.fog=new THREE.Fog(FOG,24,100);
const cam=new THREE.PerspectiveCamera(44,1,.1,120);
const rnd=(a,b)=>a+Math.random()*(b-a),pick=a=>a[Math.floor(Math.random()*a.length)];
function canvas(w,h){const c=document.createElement('canvas');c.width=w;c.height=h;return c}
function tex(c,rep){const t=new THREE.CanvasTexture(c);t.colorSpace=THREE.SRGBColorSpace;t.anisotropy=8;if(rep){t.wrapS=t.wrapT=THREE.RepeatWrapping;t.repeat.set(rep[0],rep[1])}return t}
function noise(g,w,h,n,a){for(let i=0;i<n;i++){g.fillStyle=`rgba(${Math.random()<.5?'0,0,0':'255,255,255'},${Math.random()*a})`;g.fillRect(Math.random()*w,Math.random()*h,1+Math.random()*2,1+Math.random()*2)}}
// ---- madera
function woodCanvas(base,vertical){const w=512,h=512,c=canvas(w,h),g=c.getContext('2d');g.fillStyle=base;g.fillRect(0,0,w,h);
 for(let i=0;i<140;i++){const p=Math.random()*(vertical?w:h),th=Math.random()*3+.5;g.fillStyle=`rgba(${Math.random()<.6?'40,20,6':'255,220,170'},${Math.random()*.16})`;vertical?g.fillRect(p,0,th,h):g.fillRect(0,p,w,th)}
 noise(g,w,h,2500,.1);return c}
const woodBoard=tex((()=>{const c=canvas(64,64),g=c.getContext('2d');g.fillStyle='#b9783c';g.fillRect(0,0,64,64);return c})());
const woodDark=tex((()=>{const c=canvas(64,64),g=c.getContext('2d');g.fillStyle='#8a5a2e';g.fillRect(0,0,64,64);return c})());
function floorTex(){const w=512,h=512,c=canvas(w,h),g=c.getContext('2d');const n=6,pw=w/n;for(let i=0;i<n;i++){g.fillStyle=pick(['#7a4a26','#6d4122','#845230','#74461f']);g.fillRect(i*pw,0,pw,h);for(let k=0;k<30;k++){g.fillStyle=`rgba(30,12,2,${Math.random()*.15})`;g.fillRect(i*pw+Math.random()*pw,0,Math.random()*2,h)}g.fillStyle='#2a1507';g.fillRect(i*pw,0,2,h);for(let y=0;y<h;y+=170+Math.floor(Math.random()*90)){g.fillRect(i*pw,y,pw,2)}}noise(g,w,h,3000,.1);const t=tex(c,[1,1]);return t}
function carpetTex(){const w=256,h=512,c=canvas(w,h),g=c.getContext('2d');g.fillStyle='#6e1f26';g.fillRect(0,0,w,h);g.strokeStyle='#d9b35a';g.lineWidth=6;g.strokeRect(14,0,w-28,h);g.strokeStyle='#3d0f14';g.lineWidth=14;g.strokeRect(34,-10,w-68,h+20);for(let y=0;y<h;y+=64){g.fillStyle='#d9b35a';g.beginPath();g.moveTo(w/2,y+8);g.lineTo(w/2+16,y+32);g.lineTo(w/2,y+56);g.lineTo(w/2-16,y+32);g.fill()}noise(g,w,h,5000,.15);return c}
// ---- lomos
const TIT=['Ciencias Naturales','Atlas del Mundo','Matemáticas','Historia','Diccionario','Lenguaje','Biología','Geografía','Física','Química','Cuentos','Poesía','Enciclopedia','Arte','Astronomía','Ética','Música','Álgebra','Literatura','Ecología'];
const PAL=['#6b1f2a','#1d3557','#2f4a2f','#5a3a22','#a67c2e','#3b2a4a','#7a2e1f','#27474e','#8a6d3b','#2b2b2b','#c9b68a','#4e5d2a','#8c2f39','#264653','#b5651d','#0f3d3e'];
const NV=18,variants=[];
for(let i=0;i<NV;i++){const w=64,h=384,c=canvas(w,h),g=c.getContext('2d'),base=PAL[i%PAL.length];g.fillStyle=base;g.fillRect(0,0,w,h);
 const gr=g.createLinearGradient(0,0,w,0);gr.addColorStop(0,'rgba(255,255,255,.22)');gr.addColorStop(.35,'rgba(255,255,255,0)');gr.addColorStop(1,'rgba(0,0,0,.35)');g.fillStyle=gr;g.fillRect(0,0,w,h);
 const gold=Math.random()<.65?'#e3c46f':'#f3e7cf';g.fillStyle=gold;[22,30,h-30,h-22].forEach(y=>g.fillRect(4,y,w-8,Math.random()<.5?2:3));
 if(Math.random()<.5){g.fillRect(4,h*.22,w-8,2);g.fillRect(4,h*.26,w-8,4)}
 g.save();g.translate(w/2+2,h/2);g.rotate(-Math.PI/2);g.fillStyle=gold;g.font=`bold ${22+Math.floor(Math.random()*8)}px Georgia,serif`;g.textAlign='center';g.textBaseline='middle';g.fillText(pick(TIT),0,0,h-120);g.restore();
 g.beginPath();g.arc(w/2,h-52,5,0,7);g.fillStyle=gold;g.fill();noise(g,w,h,900,.2);
 const t=tex(c);const spine=new THREE.MeshStandardMaterial({map:t,roughness:.62});const cover=new THREE.MeshStandardMaterial({color:new THREE.Color(base).multiplyScalar(.75),roughness:.8});
 variants.push([spine,cover,cover,cover,cover,cover,cover].slice(0,6))}
// ---- geometría del pasillo
const Z0=8,Z1=-40,LEN=Z0-Z1,AX=2.5,ROWS=5,PITCH=.62,Y0=.22;
// piso de baldosas grandes crema arena con juntas finas (como el de PedNia)
const TILE=1.2;
const floorT=(()=>{const n=512,c=canvas(n,n),g=c.getContext('2d');
 const gr=g.createLinearGradient(0,0,n,n);gr.addColorStop(0,'#cfae76');gr.addColorStop(1,'#c7a56c');g.fillStyle=gr;g.fillRect(0,0,n,n);
 for(let i=0;i<1500;i++){g.fillStyle=`rgba(${Math.random()<.5?'255,240,210':'120,90,50'},${Math.random()*.035})`;g.fillRect(Math.random()*n,Math.random()*n,2+Math.random()*30,2+Math.random()*30)}
 g.fillStyle='#9c7d47';g.fillRect(0,0,n,5);g.fillRect(0,0,5,n);g.fillStyle='rgba(255,245,220,.35)';g.fillRect(0,5,n,2);g.fillRect(5,0,2,n);
 const t=tex(c);t.wrapS=t.wrapT=THREE.RepeatWrapping;t.repeat.set((AX*2+.7)/TILE,LEN/TILE);return t})();
const flo=new THREE.Mesh(new THREE.PlaneGeometry(AX*2+.7,LEN),new THREE.MeshStandardMaterial({map:floorT,roughness:.5,metalness:0}));flo.rotation.x=-Math.PI/2;flo.position.set(0,0,(Z0+Z1)/2);S.add(flo);
const ceil=new THREE.Mesh(new THREE.PlaneGeometry(AX*2+.7,LEN),new THREE.MeshStandardMaterial({color:0xf3e6bf,roughness:.9}));ceil.rotation.x=Math.PI/2;ceil.position.set(0,4.2,(Z0+Z1)/2);S.add(ceil);
function boxUV(geo,su,sv){const uv=geo.attributes.uv;for(let i=0;i<uv.count;i++)uv.setXY(i,uv.getX(i)*su,uv.getY(i)*sv)}
const boardM=new THREE.MeshStandardMaterial({map:woodBoard,roughness:.55}),upM=new THREE.MeshStandardMaterial({map:woodDark,roughness:.6});
const slots=variants.map(()=>[]);
for(const side of [-1,1]){ // -1 izquierda, 1 derecha
 const wallX=side*(AX+.37);const wall=new THREE.Mesh(new THREE.PlaneGeometry(LEN,4.2),new THREE.MeshStandardMaterial({color:0xefdca4,roughness:.95}));wall.rotation.y=-side*Math.PI/2;wall.position.set(wallX,2.1,(Z0+Z1)/2);S.add(wall);
 for(let k=0;k<=ROWS;k++){const g=new THREE.BoxGeometry(.36,.035,LEN);boxUV(g,1,LEN/2);const b=new THREE.Mesh(g,boardM);b.position.set(side*(AX+.18),Y0-.02+k*PITCH,(Z0+Z1)/2);S.add(b)}
 const up=new THREE.BoxGeometry(.36,ROWS*PITCH+.1,.05);for(let z=Z0;z>Z1;z-=1.4){const m=new THREE.Mesh(up,upM);m.position.set(side*(AX+.18),Y0+ROWS*PITCH/2,z);S.add(m)}
 // plinto y cornisa
 const pl=new THREE.Mesh(new THREE.BoxGeometry(.4,.2,LEN),new THREE.MeshStandardMaterial({color:0x8fb3b8,roughness:.6}));pl.position.set(side*(AX+.2),.1,(Z0+Z1)/2);S.add(pl);
 const co=new THREE.Mesh(new THREE.BoxGeometry(.5,.18,LEN),new THREE.MeshStandardMaterial({color:0xf3e6bf,roughness:.7}));co.position.set(side*(AX+.22),Y0+ROWS*PITCH+.1,(Z0+Z1)/2);S.add(co);
 for(let k=0;k<ROWS;k++){const yb=Y0+k*PITCH+.0175;let z=Z0-.1;while(z>Z1+.1){
   const w=rnd(.09,.2),h=rnd(.46,.57),d=rnd(.28,.36),v=Math.floor(Math.random()*NV);
   if(z-w<Z1)break;const lean=Math.random()<.03?rnd(-.3,.3):0;
   slots[v].push({side,x:side*(AX+.015+d/2),y:yb+h/2,z:z-w/2,w,h,d,lean,out:0,tout:0});z-=w+.002}}}
const _m=new THREE.Matrix4(),_q=new THREE.Quaternion(),_e=new THREE.Euler(),_p=new THREE.Vector3(),_s=new THREE.Vector3();
const meshes=[];variants.forEach((mats,v)=>{const list=slots[v];const im=new THREE.InstancedMesh(new THREE.BoxGeometry(1,1,1),mats,list.length);im.userData.list=list;list.forEach((it,i)=>setM(im,i,it));im.instanceMatrix.needsUpdate=true;S.add(im);meshes.push(im)});
function setM(im,i,it){_e.set(it.lean,it.side>0?Math.PI:0,0,'YXZ');_q.setFromEuler(_e);_p.set(it.x-it.side*it.out,it.y+it.out*.12,it.z);_s.set(it.d,it.h,it.w);_m.compose(_p,_q,_s);im.setMatrixAt(i,_m)}
// ---- ventana al fondo, lámparas, haces de luz
const wc=canvas(256,256),wg=wc.getContext('2d');const gg=wg.createRadialGradient(128,128,10,128,128,150);gg.addColorStop(0,'#fffbe8');gg.addColorStop(1,'#ffd88a');wg.fillStyle=gg;wg.fillRect(0,0,256,256);wg.fillStyle='#3a2210';wg.fillRect(122,0,12,256);wg.fillRect(0,122,256,12);wg.fillRect(0,0,256,10);wg.fillRect(0,246,256,10);wg.fillRect(0,0,10,256);wg.fillRect(246,0,10,256);
const win=new THREE.Mesh(new THREE.PlaneGeometry(3.6,3.6),new THREE.MeshBasicMaterial({map:tex(wc),fog:false,toneMapped:false}));win.position.set(0,2.3,Z1+.1);S.add(win);
function glowTex(){const c=canvas(128,128),g=c.getContext('2d'),r=g.createRadialGradient(64,64,0,64,64,64);r.addColorStop(0,'rgba(255,230,170,1)');r.addColorStop(1,'rgba(255,200,120,0)');g.fillStyle=r;g.fillRect(0,0,128,128);return new THREE.CanvasTexture(c)}
const GT=glowTex();const gl=new THREE.Sprite(new THREE.SpriteMaterial({map:GT,blending:THREE.AdditiveBlending,fog:false,depthWrite:false,opacity:.9}));gl.scale.set(22,22,1);gl.position.set(0,2.3,Z1+1);S.add(gl);
const HL=new THREE.HemisphereLight(0xfff1d6,0xc98a4b,1.0);S.add(HL);
const lamps=[];for(let z=-2;z>Z1+4;z-=7){const pl=new THREE.PointLight(0xfff0d0,34,18,1.4);pl.position.set(0,3.5,z);S.add(pl);lamps.push(pl)}
// techo de PedNia: paneles hexagonales mates con tiras LED blancas en algunos bordes, sombra suave y vigas crema
{const HC=[0x2f8f26,0xb8381c,0x0e5a85,0x857a6c,0x2f8f26,0xb8381c,0x0e5a85,0x0e5a85],led=new THREE.MeshBasicMaterial({color:0xffffff,toneMapped:false});
 const sc=canvas(128,128),sg=sc.getContext('2d'),sr=sg.createRadialGradient(64,64,10,64,64,64);sr.addColorStop(0,'rgba(60,40,20,.55)');sr.addColorStop(1,'rgba(60,40,20,0)');sg.fillStyle=sr;sg.fillRect(0,0,128,128);const shT=new THREE.CanvasTexture(sc);
 for(let z=Z0-.6;z>Z1;z-=rnd(3.6,5)){const n=1+Math.floor(Math.random()*2);for(let c=0;c<n;c++){const rad=rnd(.55,.95),x=(c-(n-1)/2)*rnd(2.0,2.4)+rnd(-.3,.3),stretch=rnd(.9,1.35);
  const g=new THREE.Group(),col=pick(HC);
  const body=new THREE.Mesh(new THREE.CylinderGeometry(rad,rad,.09,6),new THREE.MeshStandardMaterial({color:col,roughness:.85}));body.position.y=-.045;g.add(body);
  // 2 o 3 bordes consecutivos con luz blanca
  const k0=Math.floor(Math.random()*6),nb=2+Math.floor(Math.random()*2);
  for(let e=0;e<nb;e++){const k=(k0+e)%6,t1=k*Math.PI/3,t2=(k+1)*Math.PI/3,p1=[Math.sin(t1)*rad*.97,Math.cos(t1)*rad*.97],p2=[Math.sin(t2)*rad*.97,Math.cos(t2)*rad*.97];
   const len=Math.hypot(p2[0]-p1[0],p2[1]-p1[1]),strip=new THREE.Mesh(new THREE.BoxGeometry(len*.94,.012,.024),led);strip.position.set((p1[0]+p2[0])/2,-.092,(p1[1]+p2[1])/2);strip.rotation.y=Math.atan2(-(p2[1]-p1[1]),p2[0]-p1[0]);g.add(strip)}
  g.scale.set(stretch,1,1);g.rotation.y=rnd(0,Math.PI);g.position.set(x,4.2,z);S.add(g);
  const sh=new THREE.Mesh(new THREE.PlaneGeometry(rad*3.3*stretch,rad*3.3),new THREE.MeshBasicMaterial({map:shT,transparent:true,depthWrite:false,opacity:.8,fog:false}));sh.rotation.x=Math.PI/2;sh.position.set(x,4.195,z);S.add(sh)}}}
const shafts=[];const sc=canvas(64,256),sg=sc.getContext('2d'),sgr=sg.createLinearGradient(0,0,0,256);sgr.addColorStop(0,'rgba(255,225,160,.0)');sgr.addColorStop(.3,'rgba(255,225,160,.9)');sgr.addColorStop(1,'rgba(255,225,160,0)');sg.fillStyle=sgr;sg.fillRect(0,0,64,256);const sh=new THREE.CanvasTexture(sc);
for(let i=0;i<7;i++){const m=new THREE.Mesh(new THREE.PlaneGeometry(rnd(.8,1.6),16),new THREE.MeshBasicMaterial({map:sh,transparent:true,opacity:.05,blending:THREE.AdditiveBlending,depthWrite:false,fog:false,side:THREE.DoubleSide}));m.position.set(rnd(-1.8,1.8),2.2,Z1+9+rnd(-1,3));m.rotation.set(Math.PI/2-.35,0,rnd(-.2,.2));m.userData.ph=Math.random()*6;S.add(m);shafts.push(m)}
// ---- polvo
const N=250,pp=new Float32Array(N*3);for(let i=0;i<N;i++){pp[i*3]=rnd(-2.9,2.9);pp[i*3+1]=rnd(.2,4);pp[i*3+2]=rnd(Z1+2,Z0)}
const dg=new THREE.BufferGeometry();dg.setAttribute('position',new THREE.BufferAttribute(pp,3));const dust=new THREE.Points(dg,new THREE.PointsMaterial({map:GT,size:.06,transparent:true,opacity:.35,blending:THREE.AdditiveBlending,depthWrite:false,color:0xffe2b0}));S.add(dust);
// ---- interacción
const ray=new THREE.Raycaster();ray.far=18;const mp=new THREE.Vector2(9,9);let mx=0,my=0,hov=null,pend=false,enfocado=false;const active=new Set();
const alMover=e=>{mx=e.clientX/innerWidth-.5;my=e.clientY/innerHeight-.5;mp.set(mx*2,-my*2);if(!pend&&!enfocado){pend=true;requestAnimationFrame(pick_)}};
addEventListener('pointermove',alMover);
function pick_(){pend=false;if(enfocado)return;ray.setFromCamera(mp,cam);const h=ray.intersectObjects(meshes,false)[0];const it=h?h.object.userData.list[h.instanceId]:null;if(hov&&hov.it!==it){hov.it.tout=0;active.add(hov)}hov=it?{im:h.object,i:h.instanceId,it}:null;if(hov){hov.it.tout=.16;active.add(hov)}}
function peek(){const im=pick(meshes),l=im.userData.list;if(!l.length)return;for(let n=0;n<40;n++){const i=Math.floor(Math.random()*l.length),it=l[i];if(it.z<cam.position.z-3&&it.z>cam.position.z-14){it.tout=.14;active.add({im,i,it});setTimeout(()=>{it.tout=0;active.add({im,i,it})},2200);return}}}
const intervaloPeek=setInterval(peek,3800);
let cx=0,cy=0,t0=performance.now(),vivo=true,raf=0;const clock=new THREE.Clock();
if(modo==='sin-intro'||adelantada)t0=performance.now()-DURACION_INTRO*1000;
// ---- búsqueda: viaje de cámara, ambiente por tipo y reposo (~12 fps con la hoja abierta)
const DIST_VIAJE=6,T_VIAJE=1.2,T_AMBIENTE=.6;let vjObj=adelantada?1:0,vj=vjObj,reposoOn=false,ultimo=0,cuadros=0,tCuadros=performance.now();
let amb=null;const colFondo=new THREE.Color(),colHL=new THREE.Color();
let tinteActual=tinteDe('contenido');
padre.dataset.reposo='0';padre.dataset.cuadros='0';
function enfocar(){if(!enfocado){enfocado=true;alEnfocar(true)}}
function frame(){if(!vivo)return;raf=requestAnimationFrame(frame);const ahoraMs=performance.now();if(!debeRenderizar({msDesdeUltimo:ahoraMs-ultimo,reposo:reposoOn}))return;const dt=Math.min((ahoraMs-(ultimo||ahoraMs))/1000,.25);ultimo=ahoraMs;const t=clock.getElapsedTime();
 vj+=(vjObj-vj)*Math.min(1,dt*3/T_VIAJE);if(Math.abs(vjObj-vj)<.002)vj=vjObj;
 if(amb){amb.t=Math.min(1,amb.t+dt/T_AMBIENTE);aplicarAmbiente(amb.t);if(amb.t>=1)amb=null}
 const ts=(performance.now()-t0)/1000,e=progresoIntro(ts,DURACION_INTRO),z=1-5*e+(ts>DURACION_INTRO?Math.sin((ts-DURACION_INTRO)*.045)*2.2:0);cam.fov=47-3*e;cam.updateProjectionMatrix();if(ts>DURACION_INTRO-.5)enfocar();cx+=(mx-cx)*.03;cy+=(my-cy)*.03;const zc=z-DIST_VIAJE*vj;cam.position.set(Math.sin(t*.1)*.15+cx*.6,1.65+Math.sin(t*.5)*.01-cy*.15,zc);cam.lookAt(cx*2.2,1.8-cy*.7,zc-15);
 shafts.forEach(m=>m.material.opacity=.045+Math.sin(t*.25+m.userData.ph)*.025);
 const a=dg.attributes.position;for(let i=0;i<N;i++){a.array[i*3+1]+=.0007+Math.sin(t*.5+i)*.0003;a.array[i*3]+=Math.sin(t*.15+i)*.0003;if(a.array[i*3+1]>4.1)a.array[i*3+1]=.2}a.needsUpdate=true;
 active.forEach(o=>{const it=o.it;it.out+=(it.tout-it.out)*.07;setM(o.im,o.i,it);o.im.instanceMatrix.needsUpdate=true;if(Math.abs(it.tout-it.out)<.002){it.out=it.tout;setM(o.im,o.i,it);active.delete(o)}});
 R.render(S,cam);cuadros++;if(ahoraMs-tCuadros>=1000){padre.dataset.cuadros=String(cuadros);cuadros=0;tCuadros=ahoraMs}}
function aplicarAmbiente(k){const h=amb.hasta,d=amb.desde;colFondo.setHex(mezclarColor(d.fondo,h.fondo,k));S.background.copy(colFondo);S.fog.color.copy(colFondo);colHL.setHex(mezclarColor(d.luz,h.luz,k));HL.color.copy(colHL)}
function ajustar(){R.setSize(innerWidth,innerHeight,false);cam.aspect=innerWidth/innerHeight;cam.updateProjectionMatrix();if(modo==='estatica')R.render(S,cam)}
addEventListener('resize',ajustar);ajustar();
if(modo==='estatica'){enfocar();cam.position.set(0,1.75,-6);cam.lookAt(0,1.8,-20);R.render(S,cam)}else frame();
return {
 saltar(){t0=performance.now()-DURACION_INTRO*1000},
 viajar(dentro){vjObj=dentro?1:0;if(modo==='estatica'){vj=vjObj}},
 ambiente(tipo){const hasta=tinteDe(tipo);padre.dataset.tinte=tipo;if(hasta===tinteActual&&!amb)return;const desde=amb?{fondo:mezclarColor(amb.desde.fondo,amb.hasta.fondo,amb.t),luz:mezclarColor(amb.desde.luz,amb.hasta.luz,amb.t)}:tinteActual;tinteActual=hasta;amb={desde,hasta,t:0};if(modo==='estatica'){amb.t=1;aplicarAmbiente(1);amb=null;R.render(S,cam)}},
 reposo(activo){reposoOn=!!activo;padre.dataset.reposo=activo?'1':'0'},
 destruir(){vivo=false;cancelAnimationFrame(raf);clearInterval(intervaloPeek);removeEventListener('pointermove',alMover);removeEventListener('resize',ajustar);
  S.traverse(o=>{if(o.geometry)o.geometry.dispose();const m=o.material;(Array.isArray(m)?m:m?[m]:[]).forEach(x=>{x.map&&x.map.dispose();x.dispose()})});R.dispose();R.domElement.remove()}
}}
