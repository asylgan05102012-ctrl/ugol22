/* Отверстие проходит весь ремонт: износ → наплавка → расточка → заводской размер.
   window.Bore(canvas) → {set(p), project(x,y,z)}; p от 0 до 4 */
(function(){
var V='attribute vec2 a;void main(){gl_Position=vec4(a,0.,1.);}';
var F=`precision highp float;
uniform vec2 R;uniform float T,P,A,ZW,ZB,ZR,FIN;uniform vec2 O;uniform vec3 C;uniform float ZOOM;
#define H 1.05
float h1(float n){return fract(sin(n)*43758.5453);}
float h2(vec2 p){return fract(sin(dot(p,vec2(41.3,289.1)))*43758.5453);}
float ns(vec2 p){vec2 i=floor(p),f=fract(p);f=f*f*(3.-2.*f);return mix(mix(h2(i),h2(i+vec2(1,0)),f.x),mix(h2(i+vec2(0,1)),h2(i+vec2(1,1)),f.x),f.y);}
float fb(vec2 p){return ns(p)*.55+ns(p*2.1+7.)*.3+ns(p*4.3+3.)*.15;}
float rad(float a,float z){
  float c=cos(a-1.15);
  float worn=1.03+.25*c*c*c*c+.075*fb(vec2(a*3.,z*5.))+.02*sin(z*34.+a*2.);
  float bead=.905+.026*abs(sin((z*13.+a*.16)*3.1416))+.012*ns(vec2(a*22.,z*9.));
  float r=mix(worn,bead,smoothstep(ZW-.05,ZW+.05,z));
  return mix(r,1.,smoothstep(ZB-.015,ZB+.015,z));}
mat2 rot(float a){float s=sin(a),c=cos(a);return mat2(c,-s,s,c);}
float box(vec3 p,vec3 b,float r){vec3 q=abs(p)-b+r;return length(max(q,0.))+min(max(q.x,max(q.y,q.z)),0.)-r;}
float mid;
float tool(vec3 p){
  float zc=max(ZW<H-.02?ZW:-9.,-9.);bool weld=ZB>H-.02;float zt=weld?ZW:ZB;
  if(ZR<-2.1){mid=3.;return 9.;}
  float r=length(p.xy);
  float bar=max(r-.3,p.z-ZR);bar=max(bar,-(length(vec2(p.x,p.z-ZR+.45))-.07));
  vec3 q=p;q.xy=rot(A)*q.xy;q.z-=clamp(zt,-H-.35,H+.25);
  float d;
  if(weld){vec3 e=q-vec3(.56,0,.0);e.xz=rot(-.5)*e.xz;d=max(length(e.yz)-.055,abs(e.x)-.26);d=min(d,max(length(e.yz)-.085,abs(e.x+.12)-.12));mid=d<bar?4.:3.;}
  else{d=max(r-.52,abs(q.z)-.13);float s=box(q-vec3(.62,0,0),vec3(.3,.085,.085),.012);vec3 k=q-vec3(.94,.05,0);k.xz=rot(.78)*k.xz;float t=box(k,vec3(.06,.035,.06),.006);mid=3.;if(s<d){d=s;mid=5.;}if(t<d){d=t;mid=6.;}if(bar<d)mid=3.;}
  if(zt>ZR-.1){mid=3.;return bar;}
  return min(d,bar);}
float clampd(vec3 p){
  float d=9.;for(int i=0;i<3;i++){vec3 q=p;q.xy=rot(float(i)*2.094+.62)*q.xy;
    float b=min(box(q-vec3(2.02+FIN*3.2,0,H+.12),vec3(.42,.22,.17),.03),box(q-vec3(2.3+FIN*3.2,0,H-.32),vec3(.17,.22,.6),.03));
    d=min(d,b);}return d;}
float bolt(vec3 p){float d=9.;for(int i=0;i<3;i++){vec3 q=p;q.xy=rot(float(i)*2.094+.62)*q.xy;q-=vec3(1.82+FIN*3.2,0,H+.36);
  vec2 k=abs(rot(.3)*q.xy);d=min(d,min(max(max(k.x*.866+k.y*.5,k.y)-.13,abs(q.z)-.08),max(length(q.xy)-.07,abs(q.z+.2)-.35)));}return d;}
float solid(vec3 p){
  float r=length(p.xy),a=atan(p.y,p.x);
  float ch=FIN*.07*smoothstep(H-.07,H,p.z);
  float ring=max(r-1.62,abs(p.z)-H);ring=max(ring,(r+p.z-1.62-H+.09)*.7071);
  float pl=max(p.z-H+.5,-p.z-H);
  float s=min(ring,pl);
  return max(s,(rad(a,p.z)+ch-r)*.8);}
float map(vec3 p){float d=solid(p);mid=1.;float m=1.;float t=tool(p);float mt=mid;if(t<d){d=t;m=mt;}float c=clampd(p);if(c<d){d=c;m=7.;}c=bolt(p);if(c<d){d=c;m=8.;}mid=m;return d;}
vec3 nor(vec3 p){vec2 e=vec2(.0016,-.0016);return normalize(e.xyy*map(p+e.xyy)+e.yyx*map(p+e.yyx)+e.yxy*map(p+e.yxy)+e.xxx*map(p+e.xxx));}
vec3 env(vec3 d,float r){
  float w=.04+r*.5;
  vec3 c=mix(vec3(.012,.016,.022),vec3(.13,.17,.22),smoothstep(-.5,1.,d.y));
  c+=vec3(1.5,1.55,1.6)*smoothstep(.5-w,.5+w*.3,d.y)*smoothstep(.93+w,.93-w,d.y)*smoothstep(.55+w,.55-w,abs(d.x+.25))/(1.+r*1.6);
  c+=vec3(.85,1.,1.25)*smoothstep(.13+w,.13-w*.5,abs(d.x-.72))*smoothstep(-.6,.3,d.y)/(1.+r);
  c+=vec3(1.1,.5,.25)*.5*smoothstep(.2+w,.2-w*.5,abs(d.x+.86))*smoothstep(.6,-.4,d.y)/(1.+r);
  return c;}
vec3 temper(float t){vec3 c=mix(vec3(.95,.8,.45),vec3(.75,.4,.16),smoothstep(0.,.25,t));c=mix(c,vec3(.5,.18,.45),smoothstep(.22,.45,t));c=mix(c,vec3(.12,.2,.72),smoothstep(.42,.66,t));c=mix(c,vec3(.32,.62,.86),smoothstep(.64,.85,t));return mix(c,vec3(.62,.65,.68),smoothstep(.85,1.1,t));}
void main(){
  vec2 uv=(2.*gl_FragCoord.xy-R)/R.y-O;
  vec3 ro=C,f=normalize(vec3(0.,0.,.25)-ro),s=normalize(cross(f,vec3(0,1,0))),u=cross(s,f);
  vec3 rd=normalize(f*ZOOM+uv.x*s+uv.y*u);
  float t=1.5,d;int k=0;
  for(int i=0;i<96;i++){d=map(ro+rd*t);if(d<.0012*t||t>14.)break;t+=d*.86;}
  vec3 col=vec3(.012,.017,.023);
  bool weld=ZB>H-.02&&ZW<H-.02&&ZW>-H+.02;
  float zt=weld?ZW:ZB;vec2 ta=vec2(cos(A),-sin(A));ta=vec2(cos(-A),sin(-A));
  vec3 tp=vec3(cos(A)*.9,-sin(A)*.9,ZW);tp=vec3(vec2(cos(A),sin(A))*mat2(1,0,0,1)*.9,ZW);
  if(t<14.){
    vec3 p=ro+rd*t;map(p);float m=mid;vec3 n=nor(p);float r=length(p.xy),a=atan(p.y,p.x);
    vec3 base=vec3(.55,.58,.62);float rough=.5;vec3 em=vec3(0);
    bool wall=m<1.5&&r<rad(a,p.z)+.05&&p.z<H-.004;
    if(m<1.5){
      if(wall){
        float wz=smoothstep(ZW-.03,ZW+.03,p.z),bz=smoothstep(ZB-.012,ZB+.012,p.z);
        vec3 wornc=mix(vec3(.2,.13,.09),vec3(.42,.4,.39),fb(vec2(a*7.,p.z*8.)));
        float hot=(p.z-ZW)*1.15+.12*ns(vec2(a*5.,p.z*7.))+.05*sin((p.z*13.+a*.16)*6.283);
        vec3 wc=temper(hot);
        base=mix(wornc,wc,wz);rough=mix(.85,.34,wz);
        if(weld){float da=mod(A-a,6.2832);em+=smoothstep(.12,.0,abs(p.z-ZW-.03))*(vec3(2.6,1.5,.6)*exp(-da*4.)+vec3(1.9,.42,.05)*exp(-da*.75));}
        base=mix(base,vec3(.86,.89,.93),bz);rough=mix(rough,.05,bz);
        n.z+=bz*.035*sin(p.z*85.);n=normalize(n);
      }else{
        float g=fb(p.xy*4.+p.z*3.);float sc=abs(sin(p.x*3.+p.y*41.+fb(p.xy*3.)*6.));
        vec3 paint=mix(vec3(.3,.31,.32),vec3(.5,.51,.53),g);paint=mix(paint,vec3(.24,.14,.09),smoothstep(.56,.72,fb(p.xy*2.3+5.))*.85*(1.-.6*FIN));
        base=paint*(.86+.14*sc);rough=.62;
        if(p.z>H-.02){float q=(r-1.02)*2.1;float ht=smoothstep(H,-.4,ZW);base=mix(base,temper(clamp(q+.12*g,0.,1.05)),ht*.7*smoothstep(1.05,.7,q));rough=mix(rough,.38,ht*.5);
          float tr=FIN*smoothstep(1.62,1.58,r);base=mix(base,vec3(.74,.77,.81),tr*.55);n=normalize(n+tr*.05*vec3(p.xy/r,0.)*sin(r*160.));rough=mix(rough,.24,tr);}
      }
    }else if(m<3.5){base=vec3(.72,.75,.79);rough=.1;if(n.z>.9){rough=.3;base*=smoothstep(.05,.07,r)*(.8+.2*sin(r*130.));}}
    else if(m<4.5){base=vec3(.85,.6,.25);rough=.25;}
    else if(m<5.5){base=vec3(.16,.17,.19);rough=.35;}
    else if(m<6.5){base=vec3(1.,.72,.22);rough=.2;}
    else if(m<7.5){base=vec3(.86,.09,.045)*(.9+.1*fb(p.xy*9.));rough=.42;}
    else{base=vec3(.2,.21,.23);rough=.3;}
    vec3 rf=reflect(rd,n);float fr=pow(1.-max(dot(n,-rd),0.),5.);
    float ao=1.;for(int i=1;i<4;i++){float e=float(i)*.11;ao-=(e-map(p+n*e))*.85/float(i);}ao=clamp(ao,.12,1.);
    if(wall)ao*=mix(.42,1.,smoothstep(-H,H*.9,p.z));
    vec3 e=env(rf,rough);float met=m>6.5&&m<7.5?.16:1.;
    vec3 L=normalize(vec3(-.45,.75,.75));float df=max(dot(n,L),0.);
    col=base*(e*met*1.15+(df*.95+.12)*mix(.9,.28,met))+fr*e*.35;
    col*=ao;
    if(weld){vec3 l=tp-p;float q=dot(l,l);float fl=.75+.25*sin(T*47.)*sin(T*31.);col+=base*vec3(.5,.75,1.4)*fl*(.3+max(dot(n,normalize(l)),0.))*.55/(.05+q);col+=base*vec3(1.,.4,.12)*.1/(.12+q);}
    col+=em;if(m<1.5&&!wall)col*=mix(1.,.16,smoothstep(1.5,4.2,r));if(p.z<H-.4&&m<1.5&&!wall)col*=.62;
  }
  if(weld){vec3 l=tp-ro;float b=dot(l,rd);if(b<t+.25){float q=length(l-rd*b);float fl=.8+.2*sin(T*53.)*sin(T*29.);col+=vec3(.75,.88,1.2)*fl*(.0035/(q*q+.0012)+.05/(q+.12));}}
  col=col/(col*.55+.62);col=mix(col,col*col*(3.-2.*col),.55);col=pow(max(col,0.),vec3(.4545*1.08));
  col+=(h2(gl_FragCoord.xy+T)-.5)*.018;
  gl_FragColor=vec4(col,1.);}`;
window.Bore=function(c,opt){
  opt=opt||{};var g=c.getContext('webgl',{antialias:false,alpha:false,powerPreference:'high-performance'});if(!g)return null;
  function sh(t,s){var x=g.createShader(t);g.shaderSource(x,s);g.compileShader(x);if(!g.getShaderParameter(x,g.COMPILE_STATUS)){console.error(g.getShaderInfoLog(x));return null}return x}
  var v=sh(g.VERTEX_SHADER,V),f=sh(g.FRAGMENT_SHADER,F);if(!v||!f)return null;
  var p=g.createProgram();g.attachShader(p,v);g.attachShader(p,f);g.linkProgram(p);if(!g.getProgramParameter(p,g.LINK_STATUS))return null;g.useProgram(p);
  g.bindBuffer(g.ARRAY_BUFFER,g.createBuffer());g.bufferData(g.ARRAY_BUFFER,new Float32Array([-1,-1,3,-1,-1,3]),g.STATIC_DRAW);g.enableVertexAttribArray(0);g.bindAttribLocation(p,0,'a');var al=g.getAttribLocation(p,'a');g.enableVertexAttribArray(al);g.vertexAttribPointer(al,2,g.FLOAT,false,0,0);
  var U={};['R','T','P','A','ZW','ZB','ZR','FIN','O','C','ZOOM'].forEach(function(n){U[n]=g.getUniformLocation(p,n)});
  var S={w:0,h:0,k:opt.scale||1,ox:0,oy:0,zoom:2.05,mx:0,my:0,p:0,A:0},cam=[0,0,5];
  function ss(a,b,x){x=Math.max(0,Math.min(1,(x-a)/(b-a)));return x*x*(3-2*x)}
  S.size=function(){var r=c.getBoundingClientRect();S.cw=r.width;S.ch=r.height;c.width=Math.max(2,Math.round(r.width*S.k));c.height=Math.max(2,Math.round(r.height*S.k));g.viewport(0,0,c.width,c.height)};
  S.draw=function(time,dt){
    var q=S.p,H=1.05;
    var zw=H+.1-(2*H+.3)*Math.max(0,Math.min(1,(q-1)/.85)),zb=H+.1-(2*H+.3)*Math.max(0,Math.min(1,(q-2.05)/.85));
    var zr=-2.2+4.3*ss(.45,.98,q);zr=q>3?2.1-4.6*ss(3.02,3.5,q):zr;
    var spin=q<.9?.25:(q<1.95?1.1:3.2);S.A+=dt*spin;S.zw=zw;S.zb=zb;S.weld=zb>H&&zw<H&&zw>-H;S.bore=zb<H&&zb>-H;
    var yaw=.6-.045*q+S.mx*.16,pt=.33-.02*q+S.my*.12,d=5.4-.12*q;
    cam=[Math.sin(yaw)*Math.cos(pt)*d,Math.sin(pt)*d,Math.cos(yaw)*Math.cos(pt)*d];
    g.uniform2f(U.R,c.width,c.height);g.uniform1f(U.T,time%100);g.uniform1f(U.P,q);g.uniform1f(U.A,S.A);g.uniform1f(U.ZW,zw);g.uniform1f(U.ZB,zb);g.uniform1f(U.ZR,zr);g.uniform1f(U.FIN,ss(2.95,3.3,q));
    g.uniform2f(U.O,S.ox,S.oy);g.uniform3f(U.C,cam[0],cam[1],cam[2]);g.uniform1f(U.ZOOM,S.zoom);g.drawArrays(g.TRIANGLES,0,3)};
  S.project=function(x,y,z){var n=function(a){var l=Math.hypot(a[0],a[1],a[2]);return[a[0]/l,a[1]/l,a[2]/l]},cr=function(a,b){return[a[1]*b[2]-a[2]*b[1],a[2]*b[0]-a[0]*b[2],a[0]*b[1]-a[1]*b[0]]},dt=function(a,b){return a[0]*b[0]+a[1]*b[1]+a[2]*b[2]};
    var f=n([-cam[0],-cam[1],.25-cam[2]]),s=n(cr(f,[0,1,0])),u=cr(s,f),e=[x-cam[0],y-cam[1],z-cam[2]],k=S.zoom/dt(e,f);
    return[(dt(e,s)*k+S.ox)*S.ch/2+S.cw/2,S.ch/2-(dt(e,u)*k+S.oy)*S.ch/2]};
  return S};
})();
