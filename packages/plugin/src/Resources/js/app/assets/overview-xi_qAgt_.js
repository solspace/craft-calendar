import{a as e,c as t,d as n,l as r,n as i,o as a,s as o,t as s}from"./translations-Cke5ZUlz.js";import{c,l,t as u,u as d}from"./create-event-DSZya0iR.js";import{n as f,r as p,t as m}from"./http-CG5Mu1NH.js";import{C as h,F as g,L as _,R as v,V as y,i as b,r as x,w as S,x as ee}from"./date-picker.theme-DUH7dQAJ.js";import{a as C,c as te,i as ne,n as w,r as T,t as re}from"./mixins-CJ2hO1zL.js";import{n as ie,t as E}from"./create-with-ai-Dmv5LlL2.js";import{a as D,c as ae,i as oe,n as O,o as se,r as ce,s as le,t as ue}from"./calendar.event-content-vNoXTFXq.js";import{c as de,f as et,o as tt}from"./date-picker-CN-eI1X2.js";import{a as nt,d as rt,n as it,r as at}from"./calendar.create-session-ClqG7idS.js";import{n as ot,t as st}from"./dist-vyfbbwW-.js";import{a as ct,c as lt,d as ut,f as dt,h as k,i as en,l as A,n as tn,o as nn,r as rn,s as an,t as on,u as sn}from"./calendar.events-CEKnM6VZ.js";import{i as cn,n as ln,r as un}from"./calendar.now-indicator-DnPQni2Q.js";import{a as dn,o as er,r as tr,t as nr}from"./calendar.day-preview-d7gXr86n.js";import{t as j}from"./components-BUl2hRLI.js";import{t as rr}from"./calendar.edited-occurrence-icon-DH-Vxww3.js";import{o as ir,r as M}from"./calendar-preview.operations-DiHZ2C5B.js";import{t as ar}from"./ai-button-DOiUrCX3.js";var N=n(r(),1),P=n(r()),F=/^(?:[a-z][a-z0-9+.-]*:|[\\/]{2})/i,I=/^[\\/]{2}/;function or(e,t){return t+e.replace(/\\/g,`/`)}var L=`popstate`;function sr(e){return typeof e==`object`&&!!e&&`pathname`in e&&`search`in e&&`hash`in e&&`state`in e&&`key`in e}function cr(e={}){return U(function(e,t){let n=t.state?.masked,{pathname:r,search:i,hash:a}=n||e.location;return lr(``,{pathname:r,search:i,hash:a},t.state&&t.state.usr||null,t.state&&t.state.key||`default`,n?{pathname:e.location.pathname,search:e.location.search,hash:e.location.hash}:void 0)},function(e,t){return typeof t==`string`?t:V(t)},null,e)}function R(e,t){if(e===!1||e==null)throw Error(t)}function z(e,t){if(!e){typeof console<`u`&&console.warn(t);try{throw Error(t)}catch{}}}function B(e,t){return{usr:e.state,key:e.key,idx:t,masked:e.mask?{pathname:e.pathname,search:e.search,hash:e.hash}:void 0}}function lr(e,t,n=null,r,i){return{pathname:typeof e==`string`?e:e.pathname,search:``,hash:``,...typeof t==`string`?H(t):t,state:n,key:t&&t.key||r||Math.random().toString(36).substring(2,10),mask:i}}function V({pathname:e=`/`,search:t=``,hash:n=``}){return t&&t!==`?`&&(e+=t.charAt(0)===`?`?t:`?`+t),n&&n!==`#`&&(e+=n.charAt(0)===`#`?n:`#`+n),e}function H(e){let t={};if(e){let n=e.indexOf(`#`);n>=0&&(t.hash=e.substring(n),e=e.substring(0,n));let r=e.indexOf(`?`);r>=0&&(t.search=e.substring(r),e=e.substring(0,r)),e&&(t.pathname=e)}return t}function U(e,t,n,r={}){let{window:i=document.defaultView,v5Compat:a=!1}=r,o=i.history,s=`POP`,c=null,l=u();l??(l=0,o.replaceState({...o.state,idx:l},``));function u(){return(o.state||{idx:null}).idx}function d(){s=`POP`;let e=u(),t=e==null?null:e-l;l=e,c&&c({action:s,location:p.location,delta:t})}function f(e){return ur(i,e)}let p={get action(){return s},get location(){return e(i,o)},listen(e){if(c)throw Error(`A history only accepts one active listener`);return i.addEventListener(L,d),c=e,()=>{i.removeEventListener(L,d),c=null}},createHref(e){return t(i,e)},createURL:f,encodeLocation(e){let t=f(e);return{pathname:t.pathname,search:t.search,hash:t.hash}},push:function(e,t){s=`PUSH`;let r=sr(e)?e:lr(p.location,e,t);n&&n(r,e),l=u()+1;let d=B(r,l),f=p.createHref(r.mask||r);try{o.pushState(d,``,f)}catch(e){if(e instanceof DOMException&&e.name===`DataCloneError`)throw e;i.location.assign(f)}a&&c&&c({action:s,location:p.location,delta:1})},replace:function(e,t){s=`REPLACE`;let r=sr(e)?e:lr(p.location,e,t);n&&n(r,e),l=u();let i=B(r,l),d=p.createHref(r.mask||r);o.replaceState(i,``,d),a&&c&&c({action:s,location:p.location,delta:0})},go(e){return o.go(e)}};return p}function ur(e,t,n=!1){let r=`http://localhost`;e&&(r=e.location.origin===`null`?e.location.href:e.location.origin),R(r,`No window.location.(origin|href) available to create URL`);let i=typeof t==`string`?t:V(t);return i=i.replace(/ $/,`%20`),!n&&I.test(i)&&(i=r+i),new URL(i,r)}function dr(e,t,n=`/`){return ei(e,t,n,!1)}function ei(e,t,n,r,i){let a=q((typeof t==`string`?H(t):t).pathname||`/`,n);if(a==null)return null;let o=i??function(e){let t=ti(e);return t.sort((e,t)=>e.score===t.score?li(e.routesMeta.map(e=>e.childrenIndex),t.routesMeta.map(e=>e.childrenIndex)):t.score-e.score),t}(e),s=null,c=function(e){try{return e.split(`/`).map(e=>decodeURIComponent(e).replace(/\//g,`%2F`)).join(`/`)}catch(t){return z(!1,`The URL path "${e}" could not be decoded because it is a malformed URL segment. This is probably due to a bad percent encoding (${t}).`),e}}(a);for(let e=0;s==null&&e<o.length;++e)s=ui(o[e],c,r);return s}function ti(e,t=[],n=[],r=``,i=!1){let a=(e,a,o=i,s)=>{let c={relativePath:s===void 0?e.path||``:s,caseSensitive:e.caseSensitive===!0,childrenIndex:a,route:e};if(c.relativePath.startsWith(`/`)){if(!c.relativePath.startsWith(r)&&o)return;R(c.relativePath.startsWith(r),`Absolute route path "${c.relativePath}" nested under path "${r}" is not valid. An absolute child route path must start with the combined path of all its parent routes.`),c.relativePath=c.relativePath.slice(r.length)}let l=J([r,c.relativePath]),u=n.concat(c);e.children&&e.children.length>0&&(R(e.index!==!0,`Index routes must not have child routes. Please remove all child routes from route path "${l}".`),ti(e.children,t,u,l,o)),(e.path!=null||e.index)&&t.push({path:l,score:ci(l,e.index),routesMeta:u.map((e,t)=>{let[n,r]=ea(e.relativePath,e.caseSensitive,t===u.length-1);return{...e,matcher:n,compiledParams:r}})})};return e.forEach((e,t)=>{if(e.path===``||!e.path?.includes(`?`))a(e,t);else for(let n of ni(e.path))a(e,t,!0,n)}),t}function ni(e){let t=e.split(`/`);if(t.length===0)return[];let[n,...r]=t,i=n.endsWith(`?`),a=n.replace(/\?$/,``);if(r.length===0)return i?[a,``]:[a];let o=ni(r.join(`/`)),s=[];return s.push(...o.map(e=>e===``?a:[a,e].join(`/`))),i&&s.push(...o),s.map(t=>e.startsWith(`/`)&&t===``?`/`:t)}var ri=/^:[\w-]+$/,ii=3,ai=2,oi=1,W=10,G=-2,si=e=>e===`*`;function ci(e,t){let n=e.split(`/`),r=n.length;return n.some(si)&&(r+=G),t&&(r+=ai),n.filter(e=>!si(e)).reduce((e,t)=>e+(ri.test(t)?ii:t===``?oi:W),r)}function li(e,t){return e.length===t.length&&e.slice(0,-1).every((e,n)=>e===t[n])?e[e.length-1]-t[t.length-1]:0}function ui(e,t,n=!1){let{routesMeta:r}=e,i={},a=`/`,o=[];for(let e=0;e<r.length;++e){let s=r[e],c=e===r.length-1,l=a===`/`?t:t.slice(a.length)||`/`,u={path:s.relativePath,caseSensitive:s.caseSensitive,end:c},d=s.matcher&&s.compiledParams?di(u,l,s.matcher,s.compiledParams):K(u,l),f=s.route;if(!d&&c&&n&&!r[r.length-1].route.index&&(d=K({path:s.relativePath,caseSensitive:s.caseSensitive,end:!1},l)),!d)return null;Object.assign(i,d.params),o.push({params:i,pathname:J([a,d.pathname]),pathnameBase:sa(J([a,d.pathnameBase])),route:f}),d.pathnameBase!==`/`&&(a=J([a,d.pathnameBase]))}return o}function K(e,t){typeof e==`string`&&(e={path:e,caseSensitive:!1,end:!0});let[n,r]=ea(e.path,e.caseSensitive,e.end);return di(e,t,n,r)}function di(e,t,n,r){let i=t.match(n);if(!i)return null;let a=i[0],o=Y(a,1),s=i.slice(1);return{params:r.reduce((e,{paramName:t,isOptional:n},r)=>{if(t===`*`){let e=s[r]||``;o=Y(a.slice(0,a.length-e.length),1)}let i=s[r];return e[t]=n&&!i?void 0:(i||``).replace(/%2F/g,`/`),e},{}),pathname:a,pathnameBase:o,pattern:e}}function ea(e,t=!1,n=!0){z(e===`*`||!e.endsWith(`*`)||e.endsWith(`/*`),`Route path "${e}" will be treated as if it were "${e.replace(/\*$/,`/*`)}" because the \`*\` character must always follow a \`/\` in the pattern. To get rid of this warning, please change the route path to "${e.replace(/\*$/,`/*`)}".`);let r=[],i=`^`+e.replace(/\/*\*?$/,``).replace(/^\/*/,`/`).replace(/[\\.*+^${}|()[\]]/g,`\\$&`).replace(/\/:([\w-]+)(\?)?/g,(e,t,n,i,a)=>{if(r.push({paramName:t,isOptional:n!=null}),n){let t=a.charAt(i+e.length);return t&&t!==`/`?`/([^\\/]*)`:`(?:/([^\\/]*))?`}return`/([^\\/]+)`}).replace(/\/([\w-]+)\?(\/|$)/g,`(/$1)?$2`);return e.endsWith(`*`)?(r.push({paramName:`*`}),i+=e===`*`||e===`/*`?`(.*)$`:`(?:\\/(.+)|\\/*)$`):n?i+=`\\/*$`:e!==``&&e!==`/`&&(i+=`(?:(?=\\/|$))`),[new RegExp(i,t?void 0:`i`),r]}function q(e,t){if(t===`/`)return e;if(!e.toLowerCase().startsWith(t.toLowerCase()))return null;let n=t.endsWith(`/`)?t.length-1:t.length,r=e.charAt(n);return r&&r!==`/`?null:e.slice(n)||`/`}function ta(e,t=`/`){let{pathname:n,search:r=``,hash:i=``}=typeof e==`string`?H(e):e,a;return n?(n=oa(n),a=n.startsWith(`/`)||n.startsWith(`\\`)?na(n.substring(1),`/`):na(n,t)):a=t,{pathname:a,search:ca(r),hash:la(i)}}function na(e,t){let n=Y(t).split(`/`);return e.split(`/`).forEach(e=>{e===`..`?n.length>1&&n.pop():e!==`.`&&n.push(e)}),n.length>1?n.join(`/`):`/`}function ra(e,t,n,r){return`Cannot include a '${e}' character in a manually specified \`to.${t}\` field [${JSON.stringify(r)}].  Please separate it out to the \`to.${n}\` field. Alternatively you may provide the full path as a string in <Link to="..."> and the router will parse it for you.`}function ia(e){let t=e.filter((e,t)=>t===0||e.route.path&&e.route.path.length>0);return t.map((e,n)=>n===t.length-1?e.pathname:e.pathnameBase)}function aa(e,t,n,r=!1){let i;typeof e==`string`?i=H(e):(i={...e},R(!i.pathname||!i.pathname.includes(`?`),ra(`?`,`pathname`,`search`,i)),R(!i.pathname||!i.pathname.includes(`#`),ra(`#`,`pathname`,`hash`,i)),R(!i.search||!i.search.includes(`#`),ra(`#`,`search`,`hash`,i)));let a=e===``||i.pathname===``,o=a?`/`:i.pathname,s;if(o==null)s=n;else{let e=t.length-1;if(!r&&o.startsWith(`..`)){let t=o.split(`/`);for(;t[0]===`..`;)t.shift(),--e;i.pathname=t.join(`/`)}s=e>=0?t[e]:`/`}let c=ta(i,s),l=o&&o!==`/`&&o.endsWith(`/`),u=(a||o===`.`)&&n.endsWith(`/`);return!c.pathname.endsWith(`/`)&&(l||u)&&(c.pathname+=`/`),c}var oa=e=>e.replace(/[\\/]{2,}/g,`/`),J=e=>oa(e.join(`/`));function Y(e,t=0){let n=e.length;for(;n>t&&e.charCodeAt(n-1)===47;)n--;return n===e.length?e:e.slice(0,n)}var sa=e=>Y(e).replace(/^\/*/,`/`),ca=e=>!e||e===`?`?``:e.startsWith(`?`)?e:`?`+e,la=e=>!e||e===`#`?``:e.startsWith(`#`)?e:`#`+e,ua=class{constructor(e,t,n,r=!1){this.status=e,this.statusText=t||``,this.internal=r,n instanceof Error?(this.data=n.toString(),this.error=n):this.data=n}},da=typeof window<`u`&&window.document!==void 0&&window.document.createElement!==void 0;function eo(e,t){let n=e;if(typeof n!=`string`||!F.test(n))return{absoluteURL:void 0,isExternal:!1,to:n};let r=n,i=!1;if(da)try{let e=new URL(window.location.href),r=I.test(n)?new URL(or(n,e.protocol)):new URL(n),a=q(r.pathname,t);r.origin===e.origin&&a!=null?n=a+r.search+r.hash:i=!0}catch{z(!1,`<Link to="${n}"> contains an invalid URL which will probably break when clicked - please update to a valid URL path.`)}return{absoluteURL:r,isExternal:i,to:n}}Object.getOwnPropertyNames(Object.prototype).sort().join(`\0`);var to=new URL(`http://localhost`);function no(e){if(e.createURL)return e.createURL(`/`);try{return new URL(e.createHref(`/`),to)}catch{return to}}function ro(e,t){return e.origin===t.origin&&(e.origin!==`null`||e.protocol===t.protocol&&e.host===t.host)}function io(e,t){if(e.startsWith(`//`))return!0;let n=t.protocol.toLowerCase();return e.toLowerCase().startsWith(n)?t.host===``||e.slice(n.length).startsWith(`//`):!1}function ao(e,t,n,r){let i=null;try{i=e==null?null:new URL(e,n)}catch{}let a=new URL(t,n),o=i!=null&&!ro(i,n),s=!ro(a,n);if(r===`reject`){if(o||s)throw Error(`External navigation is not allowed`)}else if(s&&(i==null||!io(e,i)||!ro(i,a)))throw Error(`External navigation is not allowed`)}var oo=[`POST`,`PUT`,`PATCH`,`DELETE`];new Set(oo);var so=[`GET`,...oo];new Set(so);var co=[`about:`,`blob:`,`chrome:`,`chrome-untrusted:`,`content:`,`data:`,`devtools:`,`file:`,`filesystem:`,`javascript:`],lo=N.createContext(null);lo.displayName=`DataRouter`;var uo=N.createContext(null);uo.displayName=`DataRouterState`;var es=N.createContext(!1),ts=N.createContext({isTransitioning:!1});ts.displayName=`ViewTransition`;var ns=N.createContext(new Map);ns.displayName=`Fetchers`;var rs=N.createContext(null);rs.displayName=`Await`;var X=N.createContext(null);X.displayName=`Navigation`;var is=N.createContext(null);is.displayName=`Location`;var Z=N.createContext({outlet:null,matches:[],isDataRoute:!1});Z.displayName=`Route`;var as=N.createContext(null);as.displayName=`RouteError`;var os=`REACT_ROUTER_ERROR`,ss=`REDIRECT`,cs=`ROUTE_ERROR_RESPONSE`;function ls(e){if(e.startsWith(`${os}:${ss}:{`))try{let t=JSON.parse(e.slice(28));if(typeof t==`object`&&t&&typeof t.status==`number`&&typeof t.statusText==`string`&&typeof t.location==`string`&&typeof t.reloadDocument==`boolean`&&typeof t.replace==`boolean`)return t}catch{}}function us(e){if(e.startsWith(`${os}:${cs}:{`))try{let t=JSON.parse(e.slice(40));if(typeof t==`object`&&t&&typeof t.status==`number`&&typeof t.statusText==`string`)return new ua(t.status,t.statusText,t.data)}catch{}}function ds(e,{relative:t}={}){R(ec(),`useHref() may be used only in the context of a <Router> component.`);let{basename:n,navigator:r}=N.useContext(X),{hash:i,pathname:a,search:o}=ac(e,{relative:t}),s=a;return n!==`/`&&(s=a===`/`?n:J([n,a])),r.createHref({pathname:s,search:o,hash:i})}function ec(){return N.useContext(is)!=null}function Q(){return R(ec(),`useLocation() may be used only in the context of a <Router> component.`),N.useContext(is).location}var tc=`You should call navigate() in a React.useEffect(), not when your component is first rendered.`;function nc(e){N.useContext(X).static||N.useLayoutEffect(e)}function rc(){R(ec(),`useNavigate() may be used only in the context of a <Router> component.`);let e=N.useContext(lo),{basename:t,navigator:n}=N.useContext(X),{matches:r}=N.useContext(Z),{pathname:i}=Q(),a=JSON.stringify(ia(r)),o=N.useRef(!1);return nc(()=>{o.current=!0}),N.useCallback((r,s={})=>{if(z(o.current,tc),!o.current)return;if(typeof r==`number`){n.go(r);return}let c=aa(r,JSON.parse(a),i,s.relative===`path`);e==null&&t!==`/`&&(c.pathname=c.pathname===`/`?t:J([t,c.pathname])),ao(typeof r==`string`?r:V(r),n.createHref(c),no(n),`reject`),(s.replace?n.replace:n.push)(c,s.state,s)},[t,n,a,i,e])}var ic=N.createContext(null);function ac(e,{relative:t}={}){let{matches:n}=N.useContext(Z),{pathname:r}=Q(),i=JSON.stringify(ia(n));return N.useMemo(()=>aa(e,JSON.parse(i),r,t===`path`),[e,i,r,t])}function oc(e,t,n){R(ec(),`useRoutes() may be used only in the context of a <Router> component.`);let{navigator:r}=N.useContext(X),{matches:i}=N.useContext(Z),a=i[i.length-1],o=a?a.params:{},s=a?a.pathname:`/`,c=a?a.pathnameBase:`/`,l=a&&a.route;{let e=l&&l.path||``;al(s,!l||e.endsWith(`*`)||e.endsWith(`*?`),`You rendered descendant <Routes> (or called \`useRoutes()\`) at "${s}" (under <Route path="${e}">) but the parent route path has no trailing "*". This means if you navigate deeper, the parent won't match anymore and therefore the child routes will never render.

Please change the parent <Route path="${e}"> to <Route path="${e===`/`?`*`:`${e}/*`}">.`)}let u=Q(),d;if(t){let e=typeof t==`string`?H(t):t;R(c===`/`||e.pathname?.startsWith(c),`When overriding the location using \`<Routes location>\` or \`useRoutes(routes, location)\`, the location pathname must begin with the portion of the URL pathname that was matched by all parent routes. The current pathname base is "${c}" but pathname "${e.pathname}" was given in the \`location\` prop.`),d=e}else d=u;let f=d.pathname||`/`,p=f;if(c!==`/`){let e=c.replace(/^\//,``).split(`/`);p=`/`+f.replace(/^\//,``).split(`/`).slice(e.length).join(`/`)}let m=n&&n.state.matches.length?n.state.matches.map(e=>Object.assign(e,{route:n.manifest[e.route.id]||e.route})):dr(e,{pathname:p});z(l||m!=null,`No routes matched location "${d.pathname}${d.search}${d.hash}" `),z(m==null||m[m.length-1].route.element!==void 0||m[m.length-1].route.Component!==void 0||m[m.length-1].route.lazy!==void 0,`Matched leaf route at location "${d.pathname}${d.search}${d.hash}" does not have an element or Component. This means it will render an <Outlet /> with a null value by default resulting in an "empty" page.`);let h=el(m&&m.map(e=>Object.assign({},e,{params:Object.assign({},o,e.params),pathname:J([c,r.encodeLocation?r.encodeLocation(e.pathname.replace(/%/g,`%25`).replace(/\?/g,`%3F`).replace(/#/g,`%23`)).pathname:e.pathname]),pathnameBase:e.pathnameBase===`/`?c:J([c,r.encodeLocation?r.encodeLocation(e.pathnameBase.replace(/%/g,`%25`).replace(/\?/g,`%3F`).replace(/#/g,`%23`)).pathname:e.pathnameBase])})),i,n);return t&&h?N.createElement(is.Provider,{value:{location:{pathname:`/`,search:``,hash:``,state:null,key:`default`,mask:void 0,...d},navigationType:`POP`}},h):h}var sc=N.createElement(function(){let e=function(){let e=N.useContext(as),t=function(e){let t=N.useContext(uo);return R(t,tl(e)),t}(`useRouteError`),n=nl(`useRouteError`);return e===void 0?t.errors?.[n]:e}(),t=e!=null&&typeof e.status==`number`&&typeof e.statusText==`string`&&typeof e.internal==`boolean`&&`data`in e?`${e.status} ${e.statusText}`:e instanceof Error?e.message:JSON.stringify(e),n=e instanceof Error?e.stack:null,r=`rgba(200,200,200, 0.5)`,i={padding:`0.5rem`,backgroundColor:r},a={padding:`2px 4px`,backgroundColor:r},o=null;return console.error(`Error handled by React Router default ErrorBoundary:`,e),o=N.createElement(N.Fragment,null,N.createElement(`p`,null,`💿 Hey developer 👋`),N.createElement(`p`,null,`You can provide a way better UX than this when your app throws errors by providing your own `,N.createElement(`code`,{style:a},`ErrorBoundary`),` or`,` `,N.createElement(`code`,{style:a},`errorElement`),` prop on your route.`)),N.createElement(N.Fragment,null,N.createElement(`h2`,null,`Unexpected Application Error!`),N.createElement(`h3`,{style:{fontStyle:`italic`}},t),n?N.createElement(`pre`,{style:i},n):null,o)},null),cc=class extends N.Component{constructor(e){super(e),this.state={location:e.location,revalidation:e.revalidation,error:e.error}}static getDerivedStateFromError(e){return{error:e}}static getDerivedStateFromProps(e,t){return t.location!==e.location||t.revalidation!==`idle`&&e.revalidation===`idle`?{error:e.error,location:e.location,revalidation:e.revalidation}:{error:e.error===void 0?t.error:e.error,location:t.location,revalidation:e.revalidation||t.revalidation}}componentDidCatch(e,t){this.props.onError?this.props.onError(e,t):console.error(`React Router caught the following error during render`,e)}render(){let e=this.state.error;if(this.context&&typeof e==`object`&&e&&`digest`in e&&typeof e.digest==`string`){let t=us(e.digest);t&&(e=t)}let t=e===void 0?this.props.children:N.createElement(Z.Provider,{value:this.props.routeContext},N.createElement(as.Provider,{value:e,children:this.props.component}));return this.context?N.createElement(uc,{error:e},t):t}};cc.contextType=es;var lc=new WeakMap;function uc({children:e,error:t}){let{basename:n,navigator:r}=N.useContext(X);if(typeof t==`object`&&t&&`digest`in t&&typeof t.digest==`string`){let e=ls(t.digest);if(e){let i=lc.get(t);if(i)throw i;let a=eo(e.location,n),o=a.absoluteURL||a.to;if(ao(e.location,o,no(r),`allow-explicit`),function(e){try{return co.includes(new URL(e).protocol)}catch{return!1}}(o))throw Error(`Invalid redirect location`);if(da&&!lc.get(t)){if(a.isExternal||e.reloadDocument)window.location.href=o;else{let n=Promise.resolve().then(()=>window.__reactRouterDataRouter.navigate(a.to,{replace:e.replace}));throw lc.set(t,n),n}}return N.createElement(`meta`,{httpEquiv:`refresh`,content:`0;url=${o}`})}}return e}function dc({routeContext:e,match:t,children:n}){let r=N.useContext(lo);return r&&r.static&&r.staticContext&&(t.route.errorElement||t.route.ErrorBoundary)&&(r.staticContext._deepestRenderedBoundaryId=t.route.id),N.createElement(Z.Provider,{value:e},n)}function el(e,t=[],n){let r=n?.state;if(e==null){if(!r)return null;if(r.errors)e=r.matches;else if(t.length===0&&!r.initialized&&r.matches.length>0)e=r.matches;else return null}let i=e,a=r?.errors;if(a!=null){let e=i.findIndex(e=>e.route.id&&a?.[e.route.id]!==void 0);R(e>=0,`Could not find a matching route for errors on route IDs: ${Object.keys(a).join(`,`)}`),i=i.slice(0,Math.min(i.length,e+1))}let o=!1,s=-1;if(n&&r){o=r.renderFallback;for(let e=0;e<i.length;e++){let t=i[e];if((t.route.HydrateFallback||t.route.hydrateFallbackElement)&&(s=e),t.route.id){let{loaderData:e,errors:a}=r,c=t.route.loader&&!e.hasOwnProperty(t.route.id)&&(!a||a[t.route.id]===void 0);if(t.route.lazy||c){n.isStatic&&(o=!0),i=s>=0?i.slice(0,s+1):[i[0]];break}}}}let c=n?.onError,l=r&&c?(e,t)=>{c(e,{location:r.location,params:r.matches?.[0]?.params??{},pattern:function(e){return J(e.map(e=>e.route.path).filter(Boolean))||`/`}(r.matches),errorInfo:t})}:void 0;return i.reduceRight((e,n,c)=>{let u,d=!1,f=null,p=null;r&&(u=a&&n.route.id?a[n.route.id]:void 0,f=n.route.errorElement||sc,o&&(s<0&&c===0?(al(`route-fallback`,!1,"No `HydrateFallback` element provided to render during initial hydration"),d=!0,p=null):s===c&&(d=!0,p=n.route.hydrateFallbackElement||null)));let m=t.concat(i.slice(0,c+1)),h=()=>{let t;return t=u?f:d?p:n.route.Component?N.createElement(n.route.Component,null):n.route.element?n.route.element:e,N.createElement(dc,{match:n,routeContext:{outlet:e,matches:m,isDataRoute:r!=null},children:t})};return r&&(n.route.ErrorBoundary||n.route.errorElement||c===0)?N.createElement(cc,{location:r.location,revalidation:r.revalidation,component:f,error:u,children:h(),routeContext:{outlet:null,matches:m,isDataRoute:!0},onError:l}):h()},null)}function tl(e){return`${e} must be used within a data router.  See https://reactrouter.com/en/main/routers/picking-a-router.`}function nl(e){let t=function(e){let t=N.useContext(Z);return R(t,tl(e)),t}(e),n=t.matches[t.matches.length-1];return R(n.route.id,`${e} can only be used on routes that contain a unique "id"`),n.route.id}function rl(){let{router:e}=function(e){let t=N.useContext(lo);return R(t,tl(e)),t}(`useNavigate`),t=nl(`useNavigate`),n=N.useRef(!1);return nc(()=>{n.current=!0}),N.useCallback(async(r,i={})=>{z(n.current,tc),n.current&&(typeof r==`number`?await e.navigate(r):await e.navigate(r,{fromRouteId:t,...i}))},[e,t])}var il={};function al(e,t,n){!t&&!il[e]&&(il[e]=!0,z(!1,n))}N.memo(function({routes:e,manifest:t,future:n,state:r,isStatic:i,onError:a}){return oc(e,void 0,{manifest:t,state:r,isStatic:i,onError:a,future:n})});function ol(e){return function(e){let t=N.useContext(Z).outlet;return N.useMemo(()=>t&&N.createElement(ic.Provider,{value:e},t),[t,e])}(e.context)}function sl(e){R(!1,`A <Route> is only ever to be used as the child of <Routes> element, never rendered directly. Please wrap your <Route> in a <Routes>.`)}function cl({basename:e=`/`,children:t=null,location:n,navigationType:r=`POP`,navigator:i,static:a=!1,useTransitions:o}){R(!ec(),`You cannot render a <Router> inside another <Router>. You should never have more than one in your app.`);let s=e.replace(/^\/*/,`/`),c=N.useMemo(()=>({basename:s,navigator:i,static:a,useTransitions:o,future:{}}),[s,i,a,o]);typeof n==`string`&&(n=H(n));let{pathname:l=`/`,search:u=``,hash:d=``,state:f=null,key:p=`default`,mask:m}=n,h=N.useMemo(()=>{let e=q(l,s);return e==null?null:{location:{pathname:e,search:u,hash:d,state:f,key:p,mask:m},navigationType:r}},[s,l,u,d,f,p,r,m]);return z(h!=null,`<Router basename="${s}"> is not able to match the URL "${l}${u}${d}" because it does not start with the basename, so the <Router> won't render anything.`),h==null?null:N.createElement(X.Provider,{value:c},N.createElement(is.Provider,{children:t,value:h}))}N.Component;function ll(e,t=[]){let n=[];return N.Children.forEach(e,(e,r)=>{if(!N.isValidElement(e))return;let i=[...t,r];if(e.type===N.Fragment){n.push.apply(n,ll(e.props.children,i));return}R(e.type===sl,`[${typeof e.type==`string`?e.type:e.type.name}] is not a <Route> component. All component children of <Routes> must be a <Route> or <React.Fragment>`),R(!e.props.index||!e.props.children,`An index route cannot have child routes.`);let a={id:e.props.id||i.join(`-`),caseSensitive:e.props.caseSensitive,element:e.props.element,Component:e.props.Component,index:e.props.index,path:e.props.path,middleware:e.props.middleware,loader:e.props.loader,action:e.props.action,hydrateFallbackElement:e.props.hydrateFallbackElement,HydrateFallback:e.props.HydrateFallback,errorElement:e.props.errorElement,ErrorBoundary:e.props.ErrorBoundary,hasErrorBoundary:e.props.hasErrorBoundary===!0||e.props.ErrorBoundary!=null||e.props.errorElement!=null,shouldRevalidate:e.props.shouldRevalidate,handle:e.props.handle,lazy:e.props.lazy};e.props.children&&(a.children=ll(e.props.children,i)),n.push(a)}),n}var ul=`get`,dl=`application/x-www-form-urlencoded`;function eu(e){return typeof HTMLElement<`u`&&e instanceof HTMLElement}var tu=null;function nu(){if(tu===null)try{new FormData(document.createElement(`form`),0),tu=!1}catch{tu=!0}return tu}var ru=new Set([`application/x-www-form-urlencoded`,`multipart/form-data`,`text/plain`]);function iu(e){return e!=null&&!ru.has(e)?(z(!1,`"${e}" is not a valid \`encType\` for \`<Form>\`/\`<fetcher.Form>\` and will default to "${dl}"`),null):e}function au(e,t){let n,r,i,a,o;if(eu(e)&&e.tagName.toLowerCase()===`form`){let o=e.getAttribute(`action`);r=o?q(o,t):null,n=e.getAttribute(`method`)||ul,i=iu(e.getAttribute(`enctype`))||dl,a=new FormData(e)}else if(eu(e)&&e.tagName.toLowerCase()===`button`||eu(e)&&e.tagName.toLowerCase()===`input`&&(e.type===`submit`||e.type===`image`)){let o=e.form;if(o==null)throw Error(`Cannot submit a <button> or <input type="submit"> without a <form>`);let s=e.getAttribute(`formaction`)||o.getAttribute(`action`);if(r=s?q(s,t):null,n=e.getAttribute(`formmethod`)||o.getAttribute(`method`)||ul,i=iu(e.getAttribute(`formenctype`))||iu(o.getAttribute(`enctype`))||dl,a=new FormData(o,e),!nu()){let{name:t,type:n,value:r}=e;if(n===`image`){let e=t?`${t}.`:``;a.append(`${e}x`,`0`),a.append(`${e}y`,`0`)}else t&&a.append(t,r)}}else if(eu(e))throw Error(`Cannot submit element that is not <form>, <button>, or <input type="submit|image">`);else n=ul,r=null,i=dl,o=e;return a&&i===`text/plain`&&(o=a,a=void 0),{action:r,method:n.toLowerCase(),encType:i,formData:a,body:o}}Object.getOwnPropertyNames(Object.prototype).sort().join(`\0`);function ou(e,t){if(e===!1||e==null)throw Error(t)}function su(e,t,n,r){let i=typeof e==`string`?new URL(e,typeof window>`u`?`server://singlefetch/`:window.location.origin):e;return i.pathname=n?i.pathname.endsWith(`/`)?`${i.pathname}_.${r}`:`${i.pathname}.${r}`:i.pathname===`/`?`_root.${r}`:t&&q(i.pathname,t)===`/`?`${Y(t)}/_root.${r}`:`${Y(i.pathname)}.${r}`,i}async function cu(e,t){if(e.id in t)return t[e.id];try{let n=await import(e.module);return t[e.id]=n,n}catch(t){return console.error(`Error loading route module \`${e.module}\`, reloading page...`),console.error(t),window.__reactRouterContext&&window.__reactRouterContext.isSpaMode,window.location.reload(),new Promise(()=>{})}}function lu(e){return e==null?!1:e.href==null?e.rel===`preload`&&typeof e.imageSrcSet==`string`&&typeof e.imageSizes==`string`:typeof e.rel==`string`&&typeof e.href==`string`}async function uu(e,t,n){return nd((await Promise.all(e.map(async e=>{let r=t.routes[e.route.id];if(r){let e=await cu(r,n);return e.links?e.links():[]}return[]}))).flat(1).filter(lu).filter(e=>e.rel===`stylesheet`||e.rel===`preload`).map(e=>e.rel===`stylesheet`?{...e,rel:`prefetch`,as:`style`}:{...e,rel:`prefetch`}))}function du(e,t,n,r,i,a){let o=(e,t)=>!n[t]||e.route.id!==n[t].route.id,s=(e,t)=>n[t].pathname!==e.pathname||n[t].route.path?.endsWith(`*`)&&n[t].params[`*`]!==e.params[`*`];return a===`assets`?t.filter((e,t)=>o(e,t)||s(e,t)):a===`data`?t.filter((t,a)=>{let c=r.routes[t.route.id];if(!c||!c.hasLoader)return!1;if(o(t,a)||s(t,a))return!0;if(t.route.shouldRevalidate){let r=t.route.shouldRevalidate({currentUrl:new URL(i.pathname+i.search+i.hash,window.origin),currentParams:n[0]?.params||{},nextUrl:new URL(e,window.origin),nextParams:t.params,defaultShouldRevalidate:!0});if(typeof r==`boolean`)return r}return!0}):[]}function ed(e,t,{includeHydrateFallback:n}={}){return function(e){return[...new Set(e)]}(e.map(e=>{let r=t.routes[e.route.id];if(!r)return[];let i=[r.module];return r.clientActionModule&&(i=i.concat(r.clientActionModule)),r.clientLoaderModule&&(i=i.concat(r.clientLoaderModule)),n&&r.hydrateFallbackModule&&(i=i.concat(r.hydrateFallbackModule)),r.imports&&(i=i.concat(r.imports)),i}).flat(1))}function td(e){let t={},n=Object.keys(e).sort();for(let r of n)t[r]=e[r];return t}function nd(e,t){let n=new Set,r=new Set(t);return e.reduce((e,i)=>{if(t&&(i==null||typeof i.page!=`string`)&&i.as===`script`&&i.href&&r.has(i.href))return e;let a=JSON.stringify(td(i));return n.has(a)||(n.add(a),e.push({key:a,link:i})),e},[])}function rd(){let e=N.useContext(lo);return ou(e,`You must render this element inside a <DataRouterContext.Provider> element`),e}var id=N.createContext(void 0);id.displayName=`FrameworkContext`;function ad(){let e=N.useContext(id);return ou(e,`You must render this element inside a <HydratedRouter> element`),e}function od(e,t){let n=N.useContext(id),[r,i]=N.useState(!1),[a,o]=N.useState(!1),{onFocus:s,onBlur:c,onMouseEnter:l,onMouseLeave:u,onTouchStart:d}=t,f=N.useRef(null);N.useEffect(()=>{if(e===`render`&&o(!0),e===`viewport`){let e=new IntersectionObserver(e=>{e.forEach(e=>{o(e.isIntersecting)})},{threshold:.5});return f.current&&e.observe(f.current),()=>{e.disconnect()}}},[e]),N.useEffect(()=>{if(r){let e=setTimeout(()=>{o(!0)},100);return()=>{clearTimeout(e)}}},[r]);let p=()=>{i(!0)},m=()=>{i(!1),o(!1)};return n?e===`intent`?[a,f,{onFocus:sd(s,p),onBlur:sd(c,m),onMouseEnter:sd(l,p),onMouseLeave:sd(u,m),onTouchStart:sd(d,p)}]:[a,f,{}]:[!1,f,{}]}function sd(e,t){return n=>{e&&e(n),n.defaultPrevented||t(n)}}function cd({page:e,...t}){let n=N.useContext(es),{nonce:r}=ad(),{router:i}=rd(),a=N.useMemo(()=>dr(i.routes,e,i.basename),[i.routes,e,i.basename]);return a?(t.nonce==null&&r&&(t={...t,nonce:r}),n?N.createElement(ud,{page:e,matches:a,...t}):N.createElement(dd,{page:e,matches:a,...t})):null}function ld(e){let{manifest:t,routeModules:n}=ad(),[r,i]=N.useState([]);return N.useEffect(()=>{let r=!1;return uu(e,t,n).then(e=>{r||i(e)}),()=>{r=!0}},[e,t,n]),r}function ud({page:e,matches:t,...n}){let r=Q(),{future:i}=ad(),{basename:a}=rd(),o=N.useMemo(()=>{if(e===r.pathname+r.search+r.hash)return[];let n=su(e,a,i.v8_trailingSlashAwareDataRequests,`rsc`),o=!1,s=[];for(let e of t)typeof e.route.shouldRevalidate==`function`?o=!0:s.push(e.route.id);return o&&s.length>0&&n.searchParams.set(`_routes`,s.join(`,`)),[n.pathname+n.search]},[a,i.v8_trailingSlashAwareDataRequests,e,r,t]);return N.createElement(N.Fragment,null,o.map(e=>N.createElement(`link`,{key:e,rel:`prefetch`,as:`fetch`,href:e,...n})))}function dd({page:e,matches:t,...n}){let r=Q(),{future:i,manifest:a,routeModules:o}=ad(),{basename:s}=rd(),{loaderData:c,matches:l}=function(){let e=N.useContext(uo);return ou(e,`You must render this element inside a <DataRouterStateContext.Provider> element`),e}(),u=N.useMemo(()=>du(e,t,l,a,r,`data`),[e,t,l,a,r]),d=N.useMemo(()=>du(e,t,l,a,r,`assets`),[e,t,l,a,r]),f=N.useMemo(()=>{if(e===r.pathname+r.search+r.hash)return[];let n=new Set,l=!1;if(t.forEach(e=>{let t=a.routes[e.route.id];t&&t.hasLoader&&(!u.some(t=>t.route.id===e.route.id)&&e.route.id in c&&o[e.route.id]?.shouldRevalidate||t.hasClientLoader?l=!0:n.add(e.route.id))}),n.size===0)return[];let d=su(e,s,i.v8_trailingSlashAwareDataRequests,`data`);return l&&n.size>0&&d.searchParams.set(`_routes`,t.filter(e=>n.has(e.route.id)).map(e=>e.route.id).join(`,`)),[d.pathname+d.search]},[s,i.v8_trailingSlashAwareDataRequests,c,r,a,u,t,e,o]),p=N.useMemo(()=>ed(d,a),[d,a]),m=ld(d);return N.createElement(N.Fragment,null,f.map(e=>N.createElement(`link`,{key:e,rel:`prefetch`,as:`fetch`,href:e,...n})),p.map(e=>N.createElement(`link`,{key:e,rel:`modulepreload`,href:e,...n})),m.map(({key:e,link:t})=>N.createElement(`link`,{key:e,nonce:n.nonce,...t,crossOrigin:t.crossOrigin??n.crossOrigin})))}function ef(...e){return t=>{e.forEach(e=>{typeof e==`function`?e(t):e!=null&&(e.current=t)})}}N.Component;var tf=typeof window<`u`&&window.document!==void 0&&window.document.createElement!==void 0;try{tf&&(window.__reactRouterVersion=`7.18.5`)}catch{}var nf=N.forwardRef(function({onClick:e,discover:t=`render`,prefetch:n=`none`,relative:r,reloadDocument:i,replace:a,mask:o,state:s,target:c,to:l,preventScrollReset:u,viewTransition:d,defaultShouldRevalidate:f,...p},m){let{basename:h,navigator:g,useTransitions:_}=N.useContext(X),v=typeof l==`string`&&F.test(l),y=eo(l,h);l=y.to;let b=ds(l,{relative:r}),x=Q(),S=null;if(o){let e=aa(o,[],x.mask?x.mask.pathname:`/`,!0);h!==`/`&&(e.pathname=e.pathname===`/`?h:J([h,e.pathname])),S=g.createHref(e)}let[ee,C,te]=od(n,p),ne=sf(l,{replace:a,mask:o,state:s,target:c,preventScrollReset:u,relative:r,viewTransition:d,defaultShouldRevalidate:f,useTransitions:_}),w=!(y.isExternal||i),T=N.createElement(`a`,{...p,...te,href:(w?S:void 0)||y.absoluteURL||b,onClick:w?function(t){e&&e(t),t.defaultPrevented||ne(t)}:e,ref:ef(m,C),target:c,"data-discover":!v&&t===`render`?`true`:void 0});return ee&&!v?N.createElement(N.Fragment,null,T,N.createElement(cd,{page:b})):T});nf.displayName=`Link`;var rf=N.forwardRef(function({"aria-current":e=`page`,caseSensitive:t=!1,className:n=``,end:r=!1,style:i,to:a,viewTransition:o,children:s,...c},l){let u=ac(a,{relative:c.relative}),d=Q(),f=N.useContext(uo),{navigator:p,basename:m}=N.useContext(X),h=f!=null&&ep(u)&&o===!0,g=p.encodeLocation?p.encodeLocation(u).pathname:u.pathname,_=d.pathname,v=f&&f.navigation&&f.navigation.location?f.navigation.location.pathname:null;t||(_=_.toLowerCase(),v=v?v.toLowerCase():null,g=g.toLowerCase()),v&&m&&(v=q(v,m)||v);let y=g!==`/`&&g.endsWith(`/`)?g.length-1:g.length,b=_===g||!r&&_.startsWith(g)&&_.charAt(y)===`/`,x=v!=null&&(v===g||!r&&v.startsWith(g)&&v.charAt(g.length)===`/`),S={isActive:b,isPending:x,isTransitioning:h},ee=b?e:void 0,C;C=typeof n==`function`?n(S):[n,b?`active`:null,x?`pending`:null,h?`transitioning`:null].filter(Boolean).join(` `);let te=typeof i==`function`?i(S):i;return N.createElement(nf,{...c,"aria-current":ee,className:C,ref:l,style:te,to:a,viewTransition:o},typeof s==`function`?s(S):s)});rf.displayName=`NavLink`;var af=N.forwardRef(({discover:e=`render`,fetcherKey:t,navigate:n,reloadDocument:r,replace:i,state:a,method:o=ul,action:s,onSubmit:c,relative:l,preventScrollReset:u,viewTransition:d,defaultShouldRevalidate:f,...p},m)=>{let{useTransitions:h}=N.useContext(X),g=uf(),_=df(s,{relative:l}),v=o.toLowerCase()===`get`?`get`:`post`,y=typeof s==`string`&&F.test(s);return N.createElement(`form`,{ref:m,method:v,action:_,onSubmit:r?c:e=>{if(c&&c(e),e.defaultPrevented)return;e.preventDefault();let r=e.nativeEvent.submitter,s=r?.getAttribute(`formmethod`)||o,p=()=>g(r||e.currentTarget,{fetcherKey:t,method:s,navigate:n,replace:i,state:a,relative:l,preventScrollReset:u,viewTransition:d,defaultShouldRevalidate:f});h&&n!==!1?N.startTransition(()=>p()):p()},...p,"data-discover":!y&&e===`render`?`true`:void 0})});af.displayName=`Form`;function of(e){let t=N.useContext(lo);return R(t,function(e){return`${e} must be used within a data router.  See https://reactrouter.com/en/main/routers/picking-a-router.`}(e)),t}function sf(e,{target:t,replace:n,mask:r,state:i,preventScrollReset:a,relative:o,viewTransition:s,defaultShouldRevalidate:c,useTransitions:l}={}){let u=function(){let{isDataRoute:e}=N.useContext(Z);return e?rl():rc()}(),d=Q(),f=ac(e,{relative:o});return N.useCallback(p=>{if(function(e,t){return e.button===0&&(!t||t===`_self`)&&!(e.metaKey||e.altKey||e.ctrlKey||e.shiftKey)}(p,t)){p.preventDefault();let t=n===void 0?V(d)===V(f):n,m=()=>u(e,{replace:t,mask:r,state:i,preventScrollReset:a,relative:o,viewTransition:s,defaultShouldRevalidate:c});l?N.startTransition(()=>m()):m()}},[d,u,f,n,r,i,t,e,a,o,s,c,l])}var cf=0,lf=()=>`__${String(++cf)}__`;function uf(){let{router:e}=of(`useSubmit`),{basename:t}=N.useContext(X),n=nl(`useRouteId`),r=e.fetch,i=e.navigate;return N.useCallback(async(e,a={})=>{let{action:o,method:s,encType:c,formData:l,body:u}=au(e,t);if(a.navigate===!1){let e=a.fetcherKey||lf();await r(e,n,a.action||o,{defaultShouldRevalidate:a.defaultShouldRevalidate,preventScrollReset:a.preventScrollReset,formData:l,body:u,formMethod:a.method||s,formEncType:a.encType||c,flushSync:a.flushSync})}else await i(a.action||o,{defaultShouldRevalidate:a.defaultShouldRevalidate,preventScrollReset:a.preventScrollReset,formData:l,body:u,formMethod:a.method||s,formEncType:a.encType||c,replace:a.replace,state:a.state,fromRouteId:n,flushSync:a.flushSync,viewTransition:a.viewTransition})},[r,i,t,n])}function df(e,{relative:t}={}){let{basename:n}=N.useContext(X),r=N.useContext(Z);R(r,`useFormAction must be used inside a RouteContext`);let[i]=r.matches.slice(-1),a={...ac(e||`.`,{relative:t})},o=Q();if(e==null){a.search=o.search;let e=new URLSearchParams(a.search),t=e.getAll(`index`);if(t.some(e=>e===``)){e.delete(`index`),t.filter(e=>e).forEach(t=>e.append(`index`,t));let n=e.toString();a.search=n?`?${n}`:``}}return(!e||e===`.`)&&i.route.index&&(a.search=a.search?a.search.replace(/^\?/,`?index&`):`?index`),n!==`/`&&(a.pathname=a.pathname===`/`?n:J([n,a.pathname])),V(a)}function ep(e,{relative:t}={}){let n=N.useContext(ts);R(n!=null,"`useViewTransitionState` must be used within `react-router-dom`'s `RouterProvider`.  Did you accidentally import `RouterProvider` from `react-router`?");let{basename:r}=of(`useViewTransitionState`),i=ac(e,{relative:t});if(!n.isTransitioning)return!1;let a=q(n.currentLocation.pathname,r)||n.currentLocation.pathname,o=q(n.nextLocation.pathname,r)||n.nextLocation.pathname;return K(i.pathname,o)!=null||K(i.pathname,a)!=null}var $=o(),tp=()=>$.jsx(ol,{}),np=n(t()),rp=n(a()),ip=`solspace-calendar-hidden-calendars`,ap={day:`timeGridDay`,week:`timeGridWeek`,month:`dayGridMonth`,year:`calendarYear`,agenda:`listMonth`},op=()=>{let e=window.location.pathname.split(`/`).filter(Boolean).at(-1);return e&&ap[e]||null},sp=e=>Object.entries(ap).find(([,t])=>t===e)?.[0]??`month`,cp=(e=`month`,t)=>{let n=P.useMemo(()=>{let e=Object.keys(ap),n=e.filter(e=>!t||t.includes(e));return(n.length?n:e).map(e=>ap[e])},[t]),r=P.useCallback(t=>n.includes(t)?t:n.includes(ap[e])?ap[e]:n.includes(`dayGridMonth`)?`dayGridMonth`:n[0],[e,n]),[i,a]=P.useState(()=>r(op()||ap[e]||`dayGridMonth`)),[o,s]=P.useState(!1);return P.useEffect(()=>{s(!0)},[]),{view:i,setView:e=>{a(r(e)),s(!0)},isReady:o,enabledViews:n,resolveView:r}},lp=()=>{let[e,t]=ot(ip,[]);return{hiddenCalendarIds:e,toggleCalendarVisibility:e=>{t(t=>t.includes(e)?t.filter(t=>t!==e):[...t,e])}}},up=(e,t)=>{let n=t??op(),r=n?`/${sp(n)}`:``,i=new URL(Craft.getCpUrl(`calendar/${v(e)}${r}`),window.location.origin);i.search=window.location.search,i.toString()!==window.location.href&&history.pushState(`data`,``,i.toString())},dp=`prev,today,datepicker,next`,em=(e,{datePickerButton:t})=>({prev:{text:Craft.t(`calendar`,`Previous`),icon:`chevron-left`,click:()=>{e.prev(),up(e.getDate())}},next:{text:Craft.t(`calendar`,`Next`),icon:`chevron-right`,click:()=>{e.next(),up(e.getDate())}},datepicker:t}),tm=(e,t,n)=>{let{weekStartDay:r}=l(),i=P.useRef(null),[a,o]=P.useState(!1),[s,c]=P.useState(null),[u,d]=P.useState(null),f=P.useCallback(()=>{o(!1),c(null)},[]);P.useEffect(()=>{if(!a)return;let e=e=>{let t=e.target;i.current?.contains(t)||t.closest(`.fc-datepicker-button`)||f()},t=e=>{e.key===`Escape`&&f()};return window.addEventListener(`mousedown`,e),window.addEventListener(`keydown`,t),()=>{window.removeEventListener(`mousedown`,e),window.removeEventListener(`keydown`,t)}},[f,a]);let p=P.useCallback(t=>{if(!t)return;let n=g(t);up(n),e.gotoDate(n),d(t),f()},[f,e]),m=P.useCallback((t,n)=>{let{bottom:r,right:i}=n.getBoundingClientRect();d(y(e.getDate())),o(e=>!e),c({top:r+8,left:i})},[e]);return{dateSelector:a&&s?$.jsx(nm,{view:t,agendaRange:n,popoverRef:i,position:s,selectedDate:u,weekStartDay:r,onDateSelect:p}):null,datePickerButton:{text:Craft.t(`calendar`,`Pick a Date`),icon:`datepicker`,click:m}}},nm=({view:e,agendaRange:t,popoverRef:n,position:r,selectedDate:i,weekStartDay:a,onDateSelect:o})=>{let s=e===`timeGridWeek`||e===`listMonth`&&t===`week`,c=e===`calendarYear`||e===`listMonth`&&t===`year`,l=e===`dayGridMonth`||e===`listMonth`&&!s&&!c;return $.jsx(`div`,{ref:n,className:`fc-datepicker-popover`,style:{top:r.top,left:r.left},children:$.jsx(tt,{...S(),inline:!0,selected:i,onChange:o,showMonthDropdown:!0,showYearDropdown:!0,dropdownMode:`select`,calendarStartDay:a,showWeekPicker:s,showWeekNumbers:s,showMonthYearPicker:l,showYearPicker:c})})},rm=`calendar:schedule-history-reset`,im=e=>{let[t,n]=P.useState([]),[r,i]=P.useState([]),[a,o]=P.useState(!1),s=P.useRef(!1),c=P.useCallback(()=>{n([]),i([])},[]);P.useEffect(()=>(window.addEventListener(rm,c),()=>window.removeEventListener(rm,c)),[c]);let l=P.useCallback(e=>{n(t=>[...t,e].slice(-50)),i([])},[]),u=P.useCallback(async e=>{if(s.current)return!1;s.current=!0,o(!0);try{return await e()}finally{s.current=!1,o(!1)}},[]);return{add:l,run:u,replay:P.useCallback(async a=>{let o=(a===`undo`?t:r).at(-1);o&&await u(async()=>await sn(o,a)?(a===`undo`?(n(e=>e.slice(0,-1)),i(e=>[...e,o])):(i(e=>e.slice(0,-1)),n(e=>[...e,o])),e(),!0):!1)},[t,r,u,e]),clear:c,busy:a,canUndo:t.length>0,canRedo:r.length>0}},am=e.div`
  display: flex;
  align-items: center;
  overflow: hidden;
  border-radius: var(--medium-border-radius, 4px);
  background: var(--button-bg);
`,om=e.button`
  display: flex;
  align-items: center;
  justify-content: center;
  width: 39px;
  height: 34px;
  padding: 0;
  border: 0;
  background: transparent;
  color: var(--button-text-color);
  cursor: pointer;
  & + & { border-inline-start: 1px solid var(--border-hairline-medium); }
  &:hover:not(:disabled) { background: var(--button-bg--hover); }
  &:active:not(:disabled) { background: var(--button-bg--active); }
  &:focus-visible { outline: 2px solid var(--focus-ring-color, var(--link-color)); outline-offset: -2px; }
  &:disabled { color: var(--light-text-color); opacity: 0.65; cursor: default; }
`,sm=({canUndo:e,canRedo:t,disabled:n,onReplay:r})=>(P.useEffect(()=>{let i=i=>{if(n||i.defaultPrevented||i.altKey||!(i.metaKey||i.ctrlKey))return;let a=i.target;if(a instanceof HTMLElement&&a.closest(`input, textarea, select, [contenteditable]:not([contenteditable=false]), [role=textbox]`)||document.querySelector(`.modal:not(.hidden), .cp-screen-slideout:not(.hidden)`))return;let o=i.key.toLowerCase(),s=o===`z`?i.shiftKey?`redo`:`undo`:o===`y`&&i.ctrlKey?`redo`:null;s&&(s===`undo`?e:t)&&(i.preventDefault(),r(s))};return document.addEventListener(`keydown`,i),()=>document.removeEventListener(`keydown`,i)},[e,t,n,r]),$.jsx(am,{role:`group`,"aria-label":s(`Event history`),children:[`undo`,`redo`].map(i=>$.jsx(om,{type:`button`,disabled:n||!(i===`undo`?e:t),title:s(i===`undo`?`Undo`:`Redo`),"aria-label":s(i===`undo`?`Undo`:`Redo`),onClick:()=>r(i),children:$.jsx(`svg`,{viewBox:`0 0 96 80`,width:`18`,height:`16`,"aria-hidden":`true`,focusable:`false`,children:$.jsx(`g`,{transform:i===`redo`?`translate(96 0) scale(-1 1)`:void 0,children:$.jsx(`path`,{fill:`currentColor`,d:`M37 1 1 30l36 29V41h18c15 0 23 8 23 22 0 6-2 11-5 16 12-8 19-19 19-31 0-20-14-31-37-31H37V1Z`})})})},i))})),cm=()=>new URL(window.location.href).searchParams.get(`search`)?.trim()??``,lm=({initialSearch:e,onSearchChange:t})=>{let[n,r]=P.useState(e),i=P.useId(),a=P.useRef(null);P.useEffect(()=>{let e=setTimeout(()=>t(n.trim()),250);return()=>clearTimeout(e)},[n,t]);let o=()=>{r(``),t(``),a.current?.focus()};return $.jsx(dn,{children:$.jsxs(`div`,{className:`calendar-search-toolbar`,children:[$.jsxs(`div`,{className:`calendar-search-input`,children:[$.jsx(`span`,{className:`calendar-search-icon`,"data-icon":`search`,"aria-hidden":`true`}),$.jsx(`input`,{type:`search`,ref:a,className:`text fullwidth`,"aria-label":s(`Search events`),"aria-describedby":i,placeholder:Craft.t(`app`,`Search`),value:n,onChange:e=>r(e.target.value),onKeyDown:e=>{e.key===`Escape`&&n&&(e.stopPropagation(),o())}}),n&&$.jsx(`button`,{type:`button`,className:`calendar-search-clear`,"aria-label":s(`Clear search`),"data-icon":`remove`,onClick:o})]}),$.jsx(`span`,{id:i,className:`visually-hidden`,children:s(`Searches events in the displayed date range.`)})]})})},um=(e,t,n)=>new Date(Date.UTC(e,t,n)),dm=e=>{let t=new Map;for(let n of e){let e=n.range.start,r=um(e.getUTCFullYear(),e.getUTCMonth(),e.getUTCDate());for(;r<n.range.end;){let e=_(r),i=t.get(e)??[];i.push(n),t.set(e,i),r.setUTCDate(r.getUTCDate()+1)}}for(let e of t.values())e.sort((e,t)=>Number(t.def.allDay)-Number(e.def.allDay)||(e.instance?.range.start.getTime()??0)-(t.instance?.range.start.getTime()??0)||e.def.title.localeCompare(t.def.title));return t},eh=e=>e.def.extendedProps.calendarColor||e.ui.backgroundColor||`#607d9f`,th=e=>{let t=new Map;for(let n of e){let e=!!n.def.extendedProps.cancelled,r=eh(n),i=e?`cancelled`:String(n.def.extendedProps.calendar??r);t.set(i,{color:r,cancelled:e})}return Array.from(t.entries())},nh=({content:e,disabled:t,loading:n,error:r,search:i,onDateSelect:a,onMonthSelect:o,onEventSelect:c})=>{let{language:u,weekStartDay:d,formats:f}=l(),{showPopover:m,hidePopover:h}=p(),g=P.useRef(void 0),v=e.dateProfile.currentRange.start.getUTCFullYear(),y=P.useMemo(()=>dm(te(e,!0)),[e]),b=P.useMemo(()=>new Intl.DateTimeFormat(u,{month:`long`,timeZone:`UTC`}),[u]),S=P.useMemo(()=>new Intl.DateTimeFormat(u,{weekday:`narrow`,timeZone:`UTC`}),[u]),ee=Array.from({length:7},(e,t)=>um(2023,0,1+d+t)),C=_(new Date);P.useEffect(()=>()=>{clearTimeout(g.current),h()},[h]),P.useEffect(()=>{clearTimeout(g.current),h()},[h,e.eventStore,v,t,n]);let ne=(e,r,i)=>{t||n||!r.length||m($.jsx(nr,{date:e,language:u,formats:f,events:r.map(e=>({id:e.def.publicId||e.def.defId,title:e.def.title,start:(e.instance?.range??e.range).start,end:(e.instance?.range??e.range).end,allDay:e.def.allDay,color:eh(e),cancelled:e.def.extendedProps.cancelled,calendarName:e.def.extendedProps.calendarName,overlapCount:e.def.extendedProps.overlaps?.count})),anchor:i,onEventSelect:c}),i,{position:[`bottom`,`top`,`right`,`left`],closeDelayMs:300})};return $.jsxs(tr,{children:[$.jsx(`div`,{className:`calendar-year-grid`,children:Array.from({length:12},(e,n)=>{let r=um(v,n,1),i=b.format(r),c=(r.getUTCDay()-d+7)%7,l=um(v,n+1,0).getUTCDate();return $.jsxs(`section`,{className:`calendar-year-month`,"aria-label":i,children:[$.jsx(`h3`,{children:$.jsx(`button`,{type:`button`,disabled:t,onClick:()=>o(r),children:i})}),$.jsx(`div`,{className:`calendar-year-weekdays`,"aria-hidden":`true`,children:ee.map(e=>$.jsx(`span`,{children:S.format(e)},e.getUTCDay()))}),$.jsx(`div`,{className:`calendar-year-days`,children:Array.from({length:42},(e,r)=>{let i=r-c+1;if(i<1||i>l)return $.jsx(`span`,{},r);let o=um(v,n,i),d=_(o),f=y.get(d)??[],p=th(f),m=o.toLocaleDateString(u,{dateStyle:`full`,timeZone:`UTC`}),b=s(f.length===1?`{count} event`:`{count} events`,{count:f.length}),S=f.filter(e=>e.def.extendedProps.cancelled).length;return $.jsxs(`button`,{type:`button`,className:x(`calendar-year-day`,{"is-today":d===C,"has-events":f.length>0}),"data-date":d,"aria-label":`${m}, ${b}${S?`, ${s(`Cancelled`)}: ${S}`:``}`,"aria-current":d===C?`date`:void 0,disabled:t,onClick:()=>{clearTimeout(g.current),a(o)},onMouseEnter:e=>{let t=e.currentTarget;clearTimeout(g.current),g.current=setTimeout(()=>ne(o,f,t),300)},onMouseLeave:()=>clearTimeout(g.current),onFocus:e=>{clearTimeout(g.current),ne(o,f,e.currentTarget)},onBlur:e=>{e.relatedTarget instanceof HTMLElement&&e.relatedTarget.closest(`[data-calendar-year-preview]`)||h()},children:[$.jsx(`span`,{className:`calendar-year-day-number`,children:i}),$.jsxs(`span`,{className:`calendar-year-markers`,"aria-hidden":`true`,children:[p.slice(0,3).map(([e,t])=>$.jsx(`span`,{className:x(`calendar-year-dot`,{"is-cancelled":t.cancelled}),style:{backgroundColor:t.color}},e)),p.length>3&&$.jsx(`span`,{className:`calendar-year-more`,children:`+`})]})]},r)})})]},n)})}),$.jsxs(`div`,{className:`calendar-year-footer`,children:[$.jsx(`span`,{role:`status`,children:!r&&(n||y.size===0)&&s(n?`Loading events…`:i?`No matching events in this date range.`:`No events in this date range.`)}),$.jsxs(`span`,{className:`calendar-year-legend`,children:[$.jsx(`span`,{className:`calendar-year-dot is-cancelled`,"aria-hidden":`true`}),s(`Cancelled`)]})]})]})},rh=e.div`
  position: relative;
  width: max-content;
  max-width: min(360px, calc(100vw - 32px));
  box-sizing: border-box;
  padding: 15px;
  overflow-wrap: anywhere;

  .btn:not(.action-btn) {
    max-width: 100%;
    height: auto;
    white-space: normal;
    overflow-wrap: anywhere;
  }

  hr {
    margin: 15px 0;
  }

  h3,
  p {
    text-align: center;
  }

  .calendar-label {
    display: flex;
    align-items: center;
    gap: 7px;
    margin: 0;
    color: var(--gray-600);
    font-size: 14px;
    font-weight: 500;
    line-height: 1.2;
  }

  .event-title {
    margin: 0 0 6px;
    padding-inline-end: 28px;
    font-size: 18px;
    line-height: 24px;
  }

  h1.is-cancelled {
    text-decoration: line-through;
  }

  .occurrence-status {
    margin: 12px 0 0;
    padding: 8px 10px;
    border: 1px solid;
    border-radius: var(--radius-sm);
    font-size: 13px;
    line-height: 1.4;
  }

  .occurrence-status.is-edited {
    display: flex;
    align-items: flex-start;
    gap: 6px;
    ${re};
    border-color: color-mix(in srgb, currentColor 40%, var(--calendar-popover-bg));
    background: color-mix(in srgb, currentColor 12%, var(--calendar-popover-bg));

    > svg {
      flex: none;
      margin-block-start: 2px;
    }
  }

  .occurrence-status.is-cancelled {
    border-color: var(--border-warning);
    background: var(--bg-warning);
    color: var(--fg-warning);
  }

  .occurrence-status.is-disabled {
    border-color: var(--gray-200);
    background: var(--gray-050);
    color: var(--gray-700);
  }

  .calendar-label-dot {
    display: inline-block;
    width: 10px;
    height: 10px;
    flex: 0 0 10px;
    border-radius: 50%;
  }

  .event-details {
    display: grid;
    gap: 8px;
    margin: 12px 0 0;
    line-height: 1.4;
  }

  .event-details dt {
    font-weight: 600;
  }

  .event-details > div {
    min-width: 0;
  }

  .event-details dd {
    margin: 2px 0 0;
    color: var(--gray-600);
    overflow: hidden;
  }

  .event-location {
    white-space: nowrap;
    text-overflow: ellipsis;
  }

  .event-description {
    display: -webkit-box;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 2;
  }
`,ih=e.div`
  display: flex;
  flex-wrap: wrap;
  align-items: stretch;
  justify-content: flex-end;
  gap: 8px;

  && .btn.action-btn {
    width: 40px;
    min-height: var(--input-height, 34px);
    height: auto;
    padding: 0;
    border: 1px solid var(--gray-200);
    background: var(--gray-050);

    &:hover:not(:disabled) {
      border-color: var(--gray-300);
      background: var(--gray-100);
    }

    &:active:not(:disabled),
    &.active {
      border-color: var(--gray-300);
      background: var(--gray-100);
    }
  }
`,ah=e.button`
  && {
    position: absolute;
    top: 12px;
    inset-inline-end: 12px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 24px;
    height: 24px;
    padding: 0;
    border: 0;
    background: transparent;
    color: var(--gray-600);
    cursor: pointer;
  }

  &::before {
    color: inherit;
    font-size: 16px;
  }

  &:hover:not(:disabled) {
    color: var(--link-color);
  }

  &:focus-visible {
    outline: 2px solid var(--link-color);
    outline-offset: 2px;
  }

  &:disabled {
    opacity: .5;
    cursor: default;
  }
`,oh={move:`You are moving an event.`,resize:`You are changing an event’s length.`,delete:`You are deleting an event.`},sh={move:`Which occurrences do you want to move?`,resize:`Which occurrences do you want to change?`,delete:`Which occurrences do you want to delete?`},ch={occurrence:`Only this occurrence`,following:`This and following`,series:`All occurrences`},lh=({action:e,onSelect:t,onCancel:n})=>{let{hidePopover:r}=p(),[i,a]=P.useState(null),o=P.useRef(!0),c=P.useRef(!1),l=i!==null;P.useEffect(()=>()=>{o.current=!1,c.current||n?.()},[]);let u=P.useCallback(()=>{l||r()},[r,l]);st(`keydown`,e=>{e.key===`Escape`&&u()});let d=async e=>{if(!l){c.current=!0,a(e);try{await t(e)&&r()}finally{o.current&&a(null)}}};return $.jsxs(rh,{children:[$.jsx(`h3`,{children:s(oh[e])}),$.jsx(`p`,{children:s(sh[e])}),$.jsx(`hr`,{}),$.jsxs(j,{$direction:`column`,$alignItems:`center`,$gap:8,children:[[`occurrence`,`following`,`series`].map(e=>$.jsx(`button`,{type:`button`,className:x(`btn small`,e===`occurrence`&&`submit`,l&&`disabled`),disabled:l,onClick:()=>d(e),children:s(i===e?`Processing...`:ch[e])},e)),$.jsx(`button`,{type:`button`,className:x(`btn small`,l&&`disabled`),disabled:l,onClick:u,children:s(`Cancel`)})]})]})},uh=({actions:e,disabled:t})=>{let{eventActionIcons:n}=l(),{keepPopoverOpen:r}=p(),i=P.useRef(null),a=P.useRef({actions:e,disabled:t}),o=JSON.stringify(e.map(({label:e,destructive:t,icon:r,color:i})=>({label:e,destructive:t,icon:r?n?.[r]:void 0,color:i})));return P.useEffect(()=>{a.current={actions:e,disabled:t}},[e,t]),P.useEffect(()=>{let e=i.current;if(!e)return;let t=document.createElement(`div`);t.className=`menu menu--disclosure calendar-event-action-menu`,t.setAttribute(`aria-label`,s(`More actions`));let n=document.createElement(`ul`);t.append(n),JSON.parse(o).forEach((e,r)=>{e.destructive&&r>0&&(t.append(document.createElement(`hr`)),n=document.createElement(`ul`),t.append(n));let i=document.createElement(`li`),a=document.createElement(`a`);if(a.className=`menu-item`,e.icon){let t=document.createElement(`span`);t.className=e.color?`icon ${e.color}`:`icon`,t.setAttribute(`aria-hidden`,`true`),t.innerHTML=e.icon,a.append(t)}let o=document.createElement(`span`);o.className=`menu-item-label`,o.textContent=e.label,a.append(o),a.dataset.action=String(r),e.destructive&&a.classList.add(`error`),i.append(a),n.append(i)}),e.after(t);let c=new Garnish.MenuBtn(e,{onOptionSelect:e=>{a.current.disabled||(c.hideMenu(),a.current.actions[Number(e.dataset.action)]?.onSelect())}});c.menu.on(`show`,r);let l=t=>{t.key===`Escape`&&c.showingMenu&&(t.preventDefault(),t.stopPropagation(),c.hideMenu(),e.focus())};return document.addEventListener(`keydown`,l,!0),()=>{document.removeEventListener(`keydown`,l,!0),c.hideMenu(),c.destroy(),t.remove()}},[o,r]),$.jsx(`button`,{ref:i,type:`button`,className:`btn menubtn action-btn`,disabled:t,"aria-label":s(`More actions`),title:s(`More actions`)})},dh=({fcEvent:e})=>{let{hidePopover:t,showPopover:n}=p(),{currentSiteId:r,formats:i}=l(),[a,o]=P.useState(!1),[c,u]=P.useState(!1),[d,f]=P.useState(!1),[m,g]=P.useState(!1),_=a||c||d||m;st(`keydown`,e=>{e.key===`Escape`&&t()});let v=e.event,S=v.extendedProps.canEdit===!0,{end:ee,allDay:C}=v,te=v.extendedProps.calendarName,ne=typeof v.extendedProps.location==`string`?v.extendedProps.location.trim():``,w=typeof v.extendedProps.description==`string`?v.extendedProps.description.trim():``,T=v.extendedProps.calendarColor??v.backgroundColor??v.borderColor??`#607d9f`,re=P.useMemo(()=>C?de(ee,1):ee,[C,ee]),ie=!!v.extendedProps.rrule,E=ie?ir(M(v.extendedProps.rrule,v.start.getTime()/1e3)):null,D=an(String(v.id)),ae=v.allDay?`PP`:`PPp`,oe=v.extendedProps.enabled===!1,O=!!v.extendedProps.cancelled,se=!!v.extendedProps.isEdited,ce=!!v.extendedProps.hasOverride,le=()=>e.view.calendar.refetchEvents(),ue=()=>{D&&(t(),A({eventId:nn(String(v.id)),recurrenceId:D,siteId:r,onSave:le}))},et=async()=>{if(!D||_)return;f(!0);let e=await ct({event:v,recurrenceId:D,siteId:r});e?window.location.href=e:f(!1)},tt=async()=>{if(D&&!_){u(!0);try{await dt({event:v,recurrenceId:D,cancelled:!O,siteId:r,refetchEvents:le})&&t()}finally{u(!1)}}},nt=async()=>{if(!a){o(!0);try{await rn({event:v,scope:`series`,recurrenceId:D,siteId:r,refetchEvents:le})&&t()}finally{o(!1)}}},rt=()=>{n($.jsx(lh,{action:`delete`,onSelect:async e=>e===`occurrence`&&ce&&!window.confirm(s(`This occurrence has its own changes, which are deleted with it. Delete it?`))?!1:rn({event:v,scope:e,recurrenceId:D,siteId:r,refetchEvents:le})}),e.el)},it=async()=>{if(_)return;g(!0);let e=await en(v,r);e?window.location.href=e:g(!1)},at=[{label:s(m?`Duplicating...`:`Duplicate Event`),icon:`clone-dashed`,color:`fuchsia`,onSelect:()=>void it()}];return ie&&D&&at.push({label:s(`Edit occurrence`),icon:`pencil`,onSelect:ue},{label:s(d?`Processing...`:`Edit this and following occurrences`),icon:`calendar-pen`,onSelect:()=>void et()},{label:s(O?`Restore occurrence`:`Cancel occurrence`),icon:O?`rotate-left`:`ban`,onSelect:()=>void tt()}),at.push({label:s(a?`Deleting...`:`Delete`),icon:`trash`,destructive:!0,onSelect:()=>{ie?rt():window.confirm(s(`Are you sure you want to delete this event?`))&&nt()}}),$.jsxs(rh,{children:[$.jsx(ah,{type:`button`,className:`icon`,"data-icon":`remove`,"aria-label":s(`Close`),title:s(`Close`),disabled:_,onClick:t}),$.jsx(`h1`,{className:x(`event-title`,O&&`is-cancelled`),children:v.title}),te&&$.jsxs(`div`,{className:`calendar-label`,children:[$.jsx(`span`,{className:`calendar-label-dot`,style:{backgroundColor:T},"aria-hidden":`true`}),$.jsx(`span`,{children:te})]}),oe&&$.jsx(`div`,{className:`occurrence-status is-disabled`,children:s(`This event is disabled.`)}),(O||se)&&$.jsx(`div`,{className:x(`occurrence-status`,O?`is-cancelled`:`is-edited`),children:O?s(`This occurrence is cancelled.`):$.jsxs($.Fragment,{children:[$.jsx(rr,{size:14}),$.jsx(`span`,{children:s(`This occurrence has its own changes.`)})]})}),$.jsx(k,{result:v.extendedProps.overlaps,formats:i}),$.jsx(`hr`,{}),$.jsxs(`div`,{children:[$.jsxs(`b`,{children:[s(`Starts`),`:`]}),` `,b(y(v.start),ae,{locale:h()}),$.jsx(`br`,{}),$.jsxs(`b`,{children:[s(`Ends`),`:`]}),` `,b(y(re),ae,{locale:h()})]}),E&&$.jsxs(`div`,{children:[$.jsxs(`b`,{children:[s(`Repeats`),`:`]}),` `,E]}),(ne||w)&&$.jsxs(`dl`,{className:`event-details`,children:[ne&&$.jsxs(`div`,{children:[$.jsx(`dt`,{children:s(`Location`)}),$.jsx(`dd`,{className:`event-location`,children:ne})]}),w&&$.jsxs(`div`,{children:[$.jsx(`dt`,{children:s(`Description`)}),$.jsx(`dd`,{className:`event-description`,children:w})]})]}),$.jsx(`hr`,{}),$.jsxs(ih,{children:[$.jsx(`a`,{href:v.url,className:x(`btn`,S&&`submit`,_&&`disabled`),"aria-disabled":_,onClick:e=>{_&&e.preventDefault()},children:s(S?`Edit Event`:`View Event`)}),S&&$.jsx(uh,{actions:at,disabled:_})]})]})},eg=new Intl.DateTimeFormat(h().code,{weekday:`short`,timeZone:`UTC`}),tg=new Intl.DateTimeFormat(h().code,{day:`numeric`,timeZone:`UTC`}),ng=new Intl.DateTimeFormat(h().code,{weekday:`long`,timeZone:`UTC`}),rg=new Intl.DateTimeFormat(h().code,{month:`long`,year:`numeric`,timeZone:`UTC`}),ig={dayGridMonth:{dayHeaderFormat:{weekday:`long`}},listMonth:{displayEventEnd:!0,listDayFormat:{weekday:`long`,month:`long`,day:`numeric`},listDaySideFormat:!1}},ag={closeDelayMs:300,position:[`bottom`,`top`,`right`,`left`]},og=e=>{let t=Math.floor(e/60),n=e%60;return`${String(t).padStart(2,`0`)}:${String(n).padStart(2,`0`)}:00`},sg=e=>!!(e.extendedProps?.rrule||e.extendedProps?.repeats),cg=({hiddenCalendarIds:e,registerApplyAiDraft:t,selectedDate:n,onDateChange:r,miniDateSelection:i,onMiniDateSelectionHandled:a})=>{let{hidePopover:o,showPopover:s}=p(),{range:c,setRange:d}=se(),{currentDay:f,language:m,formats:h,weekStartDay:y,overlapThresholdString:b,allDayDefault:x,eventDuration:S,timeInterval:te,canEditEvents:w,isDragAndDropEnabled:T,isQuickCreateEnabled:re,currentSiteId:E,defaultCalendarView:de,enabledCalendarViews:tt}=l(),{view:ot,setView:st,isReady:ct,enabledViews:dt,resolveView:k}=cp(de,tt),en=w&&re,A=P.useRef(null),nn=P.useRef(null),[rn,sn]=P.useState(null),dn=P.useRef(c),tr=e.join(`,`),nr=P.useRef(null),j=P.useRef(void 0),rr=P.useRef(!1),ir=P.useRef(0),[M,ar]=P.useState(null),[N,F]=P.useState(null),[I,or]=P.useState(!1),[L,sr]=P.useState(cm),[cr,R]=P.useState(!1);P.useEffect(()=>{ct&&sn(nn.current?.querySelector(`.fc-header-toolbar .fc-toolbar-chunk:first-child`)??null)},[ct]);let z=P.useCallback(()=>A.current?.getApi(),[A.current]),B=P.useMemo(()=>z(),[z]),lr=P.useMemo(()=>({alignment:`center`,position:[`right`,`left`,`bottom`,`top`]}),[]),{datePickerButton:V,dateSelector:H}=tm(B,ot,c),U=un(),ur=`${Craft.t(`calendar`,`Now`)} · ${new Intl.DateTimeFormat(m,{...h.time.short.js,timeZone:`UTC`}).format(U)}`;cn(nn,z,U,ur,new Intl.DateTimeFormat(m,{weekday:`long`,month:`long`,day:`numeric`,timeZone:`UTC`}).format(U),ct),P.useEffect(()=>{if(dn.current===c)return;dn.current=c;let e=A.current?.getApi();e?.view.type===`listMonth`&&e.refetchEvents()},[c]);let dr=P.useMemo(()=>new Set(e),[e]),ei=og(te),ti=P.useMemo(()=>tn(dr,E,void 0,L),[dr,E,L]),ni=P.useMemo(()=>em(B,{datePickerButton:V}),[V,B]),ri=P.useCallback(()=>{A.current?.getApi().refetchEvents()},[]),ii=im(ri),{add:ai,run:oi,busy:W}=ii,[G,si]=P.useState(!1),ci=P.useCallback((e,t)=>{clearTimeout(j.current),o();let n=k(t);up(e,n),A.current?.getApi().changeView(n,e)},[o,k]),li=P.useCallback((e,t,n)=>{let r=A.current?.getApi(),i=r?.getEventById(e);!i||!r||W||G||I||s($.jsx(dh,{fcEvent:{event:i,el:t,jsEvent:n.nativeEvent,view:r.view}}),t)},[s,W,G,I]),ui=P.useMemo(()=>({...ig,listMonth:{...ig.listMonth,...D(c)},calendarYear:{duration:{years:1},dateAlignment:`year`,dateIncrement:{years:1},titleFormat:{year:`numeric`},content:e=>$.jsx(nh,{content:e,disabled:W||G||M!==null,loading:I,error:cr,search:L,onDateSelect:e=>ci(e,`timeGridDay`),onMonthSelect:e=>ci(e,`dayGridMonth`),onEventSelect:li})}}),[c,W,G,M,I,cr,L,ci,li]),K=P.useCallback(()=>{ar(null),F(null)},[]);P.useEffect(()=>{if(!ct)return;let e=A.current?.getApi();e&&(nr.current===null?nr.current=tr:nr.current!==tr&&(nr.current=tr,e.refetchEvents()))},[tr,ct]);let di=P.useCallback(()=>{K(),o()},[K,o]),ea=P.useCallback(e=>{let t=A.current?.getApi();t&&Number.isFinite(e.start)&&t.gotoDate(new Date(e.start*1e3)),ar(e);let n=nn.current?.querySelector(`.fc-toolbar-title`)??nn.current;F(n??null)},[]);P.useEffect(()=>{t(ea)},[ea,t]);let q=P.useCallback(e=>{if(e===L)return;clearTimeout(j.current),di(),sr(e);let t=new URL(window.location.href);e?t.searchParams.set(`search`,e):t.searchParams.delete(`search`),history.replaceState(null,``,t)},[L,di]);P.useEffect(()=>{let e=A.current?.getApi();if(!e)return;let t=e.getEvents().find(e=>nt(e));M?t?rt(t,M):e.addEvent(it(M)):t?.remove()},[M]),P.useEffect(()=>{M&&N?s($.jsx(u,{draft:M,onChange:ar,refetchEvents:ri,onConfirm:K,onCancel:di}),N,lr):o()},[di,K,M,N,o,lr,ri,s]);let ta=P.useCallback(e=>{clearTimeout(j.current),o(),e.view.calendar.getEvents().find(e=>nt(e))?.remove(),F(null),ar(at(e,{allDayDefault:x,eventDuration:S})),e.view.calendar.unselect()},[x,S,o]),na=P.useCallback(e=>{e.jsEvent.detail<2||(clearTimeout(j.current),o(),B.getEvents().find(e=>nt(e))?.remove(),F(null),ar(at({start:e.date,end:e.allDay?et(e.date,1):e.date,allDay:e.allDay},{allDayDefault:x,eventDuration:S})))},[B,x,S,o]);P.useEffect(()=>()=>clearTimeout(j.current),[]),P.useEffect(()=>{let e=A.current?.getApi();if(!e||!i)return;let t=k(e.view.type===`listMonth`?`listMonth`:`timeGridDay`);e.changeView(t,i),up(i,t),a()},[i,a,k]),P.useEffect(()=>{let e=A.current?.getApi();e&&_(e.getDate())!==_(n)&&e.gotoDate(n)},[n]);let ra=P.useCallback(()=>clearTimeout(j.current),[]),ia=P.useCallback(()=>{rr.current=!0,clearTimeout(j.current),o()},[o]),aa=P.useCallback(()=>{rr.current=!1},[]),oa=P.useCallback(e=>{ln(e),nt(e.event)&&F(e.el)},[]),J=P.useCallback(e=>{nt(e.event)&&F(t=>t===e.el?null:t)},[]),Y=P.useCallback((e,t)=>{if(nt(t.event)||W){t.revert();return}let n=async n=>{let r={event:t.event,recurrenceId:an(String(t.event.id)),scope:n,siteId:E,refetchEvents:ri,revert:t.revert,onHistoryEntry:ai},i=!1,a=await oi(()=>(i=!0,e===`move`?lt(r):ut({...r,oldEvent:t.oldEvent})));return i||t.revert(),a};sg(t.event)?(si(!0),s($.jsx(lh,{action:e,onSelect:async e=>{let t=await n(e);return si(!1),t||o(),t},onCancel:()=>{t.revert(),si(!1)}},++ir.current),t.jsEvent)):n()},[E,o,ri,s,ai,oi,W]),sa=P.useCallback(e=>{let t=g(e),n=k(`timeGridDay`);up(t,n),A.current?.getApi().changeView(n,t)},[k]),ca=P.useCallback(e=>e.view.type===`timeGridWeek`&&_(e.date)===_(U)?[`fc-title-today`]:[],[U]),la=P.useCallback(e=>{if(e.view.type===`listMonth`){let t=e;return $.jsxs(`a`,{...t.navLinkAttrs,href:Craft.getCpUrl(`calendar/${v(e.date)}/${sp(k(`timeGridDay`))}`),id:t.textId,className:`calendar-agenda-day`,"aria-label":e.text,children:[$.jsx(`span`,{className:`calendar-agenda-day-number`,"aria-hidden":`true`,children:tg.format(e.date)}),$.jsxs(`span`,{className:`calendar-agenda-day-label`,"aria-hidden":`true`,children:[$.jsx(`span`,{children:ng.format(e.date)}),$.jsx(`span`,{className:`calendar-agenda-day-month`,children:rg.format(e.date)})]}),_(e.date)===_(U)&&$.jsx(`span`,{className:`calendar-agenda-today`,children:Craft.t(`calendar`,`Today`)})]})}if(e.view.type!==`timeGridWeek`)return e.text;let t=eg.format(e.date),n=tg.format(e.date);return $.jsxs($.Fragment,{children:[$.jsx(`span`,{className:`fc-day-header-label`,children:t}),$.jsx(`span`,{className:`fc-day-header-date`,children:n})]})},[k,U]);if(!ct)return null;let ua=document.querySelector(`[data-calendar-history-root]`),da=w&&T?$.jsx(sm,{canUndo:ii.canUndo,canRedo:ii.canRedo,disabled:W||I||G||M!==null,onReplay:e=>{o(),ii.replay(e)}}):null,eo=document.querySelector(`[data-calendar-search-root]`),to=$.jsx(lm,{initialSearch:L,onSearchChange:q});return $.jsxs(er,{ref:nn,children:[eo?np.createPortal(to,eo):to,ua?np.createPortal(da,ua):da,ot===`listMonth`&&rn&&np.createPortal($.jsx(oe,{range:c,disabled:W||G||M!==null,onChange:e=>{clearTimeout(j.current),o(),d(e)}}),rn),cr&&$.jsxs(`div`,{className:`calendar-event-load-error`,children:[$.jsx(`span`,{role:`alert`,children:Craft.t(`calendar`,`Couldn’t load events.`)}),$.jsx(`button`,{type:`button`,className:`btn small`,onClick:()=>{on(),ri()},children:Craft.t(`app`,`Retry`)})]}),$.jsx(ne,{...ee(),ref:A,themeSystem:`bootstrap5`,plugins:[C,le,ae,ie],customButtons:ni,initialView:ot,initialDate:f,height:ot===`listMonth`||ot===`calendarYear`?`auto`:void 0,locale:m,views:ui,timeZone:`UTC`,now:U,nowIndicator:!0,firstDay:y,nextDayThreshold:b,fixedWeekCount:!0,dayMaxEventRows:!0,editable:w&&T&&!W&&!G&&!I,selectable:en,selectMirror:!1,selectMinDistance:5,slotDuration:ei,snapDuration:ei,navLinks:!0,navLinkDayClick:sa,select:en?ta:void 0,dateClick:en?na:void 0,dayHeaderClassNames:ca,dayHeaderContent:la,events:ti,eventClassNames:ue,eventContent:ce,progressiveEventRendering:!0,eventTimeFormat:h.time.short.js,loading:e=>{e&&R(!1),or(e)},eventSourceFailure:()=>R(!0),noEventsContent:()=>cr?null:$.jsx(`span`,{role:`status`,children:Craft.t(`calendar`,I?`Loading events…`:L?`No matching events in this date range.`:`No events in this date range.`)}),eventDidMount:oa,eventWillUnmount:J,eventMouseEnter:e=>{M!==null||rr.current||W||I||G||O(e.event,e.jsEvent.target)!==`ignore`&&(clearTimeout(j.current),j.current=setTimeout(()=>s($.jsx(dh,{fcEvent:e}),e.el,ag),300),e.jsEvent.preventDefault(),e.jsEvent.stopPropagation())},eventMouseLeave:ra,eventDragStart:ia,eventDragStop:aa,eventResizeStart:ia,eventResizeStop:aa,eventClick:e=>{M!==null||W||I||G?e.jsEvent.preventDefault():O(e.event,e.jsEvent.target)===`open`&&(ra(),s($.jsx(dh,{fcEvent:e}),e.el),e.jsEvent.preventDefault(),e.jsEvent.stopPropagation())},eventDrop:e=>Y(`move`,e),eventResize:e=>Y(`resize`,e),headerToolbar:{start:`title`,center:dt.join(`,`),end:dp},buttonText:{dayGridMonth:Craft.t(`calendar`,`Month`),timeGridWeek:Craft.t(`calendar`,`Week`),timeGridDay:Craft.t(`calendar`,`Day`),listMonth:Craft.t(`calendar`,`Agenda`),calendarYear:Craft.t(`calendar`,`Year`),today:Craft.t(`calendar`,`Today`)},datesSet:({view:e})=>{r(e.calendar.getDate()),setTimeout(()=>{st(e.type),up(e.calendar.getDate(),e.type)},50)}}),H]})},lg=P.createContext(null),ug=()=>P.useContext(lg),dg=()=>{window.location.href=Craft.getCpUrl(`calendar/settings/solspaceai`)},e_=({buttonRef:e,isSolspaceAiConnected:t,canEditEvents:n})=>{let{showPopover:r,hidePopover:i}=p(),a=ug();return n?$.jsx(ar,{ref:e,connected:t,onClick:()=>{if(!t||!a){dg();return}let n=e.current;n&&r($.jsx(E,{onCancel:i,onApplyDraft:e=>{a.applyAiDraft(e),i()}}),n,{alignment:`end`,position:[`bottom`,`top`,`right`,`left`]})}}):null},t_=e.div`
  color: var(--gray-600);
`,n_=e.div`
  display: grid;
  grid-template-columns: 20px 1fr 20px;
  align-items: center;
  margin-bottom: 10px;

  > span {
    color: var(--gray-600);
    font-size: 13px;
    font-weight: 600;
    text-align: center;
    white-space: nowrap;
  }
`,r_=e.button`
  position: relative;
  width: 20px;
  height: 20px;
  margin: 0;
  padding: 0;
  border: 0;
  border-radius: 3px;
  background: transparent;
  cursor: pointer;

  &::before {
    content: "";
    position: absolute;
    top: 6px;
    left: ${({$next:e})=>e?`4px`:`7px`};
    width: 7px;
    height: 7px;
    border: solid var(--gray-600);
    border-width: 0 0 2px 2px;
    transform: rotate(${({$next:e})=>e?`225deg`:`45deg`});
  }

  &:hover {
    background: var(--button-bg--hover);
  }
`,i_=e.div`
  display: grid;
  grid-template-columns: repeat(7, minmax(0, 1fr));
  margin-bottom: 7px;

  span {
    color: var(--gray-600);
    font-size: 13px;
    font-weight: 600;
    text-align: center;
  }
`,a_=e.div`
  display: grid;
  grid-template-columns: repeat(7, minmax(0, 1fr));
  row-gap: 4px;
`,o_=e.button`
  justify-self: center;
  display: inline-flex;
  width: 24px;
  height: 24px;
  align-items: center;
  justify-content: center;
  margin: 0;
  padding: 0;
  border: 0;
  border-radius: ${({$isToday:e})=>e?`50%`:`3px`};
  background: ${({$isToday:e})=>e?`var(--primary-button-bg)`:`transparent`};
  color: ${({$isCurrentMonth:e,$isToday:t})=>t?`var(--white)`:e?`var(--gray-600)`:`var(--light-text-color)`};
  cursor: pointer;
  font-size: 13px;
  line-height: 1;

  &:hover {
    background: ${({$isToday:e})=>e?`var(--primary-button-bg)`:`var(--button-bg--hover)`};
  }
`,s_=(e,t,n)=>new Date(Date.UTC(e,t,n)),c_=e=>s_(e.getUTCFullYear(),e.getUTCMonth(),1),l_=(e,t)=>s_(e.getUTCFullYear(),e.getUTCMonth()+t,1),u_=({selectedDate:e,onDateSelect:t})=>{let{language:n,weekStartDay:r}=l(),[i,a]=P.useState(()=>c_(e));P.useEffect(()=>{a(c_(e))},[e]);let o=P.useMemo(()=>new Intl.DateTimeFormat(n,{month:`long`,year:`numeric`,timeZone:`UTC`}),[n]),s=P.useMemo(()=>new Intl.DateTimeFormat(n,{weekday:`narrow`,timeZone:`UTC`}),[n]),c=P.useMemo(()=>Array.from({length:7},(e,t)=>s.format(s_(2023,0,1+r+t))),[r,s]),u=P.useMemo(()=>{let e=i.getUTCFullYear(),t=i.getUTCMonth(),n=s_(e,t,1),a=s_(e,t+1,0),o=(n.getUTCDay()-r+7)%7,s=((r+6)%7-a.getUTCDay()+7)%7,c=o+a.getUTCDate()+s;return Array.from({length:c},(n,r)=>s_(e,t,1-o+r))},[i,r]),d=_(new Date);return $.jsxs(t_,{children:[$.jsxs(n_,{children:[$.jsx(r_,{"aria-label":Craft.t(`calendar`,`Previous month`),type:`button`,onClick:()=>a(e=>l_(e,-1))}),$.jsx(`span`,{children:o.format(i)}),$.jsx(r_,{"aria-label":Craft.t(`calendar`,`Next month`),type:`button`,$next:!0,onClick:()=>a(e=>l_(e,1))})]}),$.jsx(i_,{children:c.map((e,t)=>$.jsx(`span`,{children:e},`${e}-${t}`))}),$.jsx(a_,{children:u.map(e=>{let r=_(e);return $.jsx(o_,{"aria-label":e.toLocaleDateString(n,{timeZone:`UTC`}),type:`button`,$isCurrentMonth:e.getUTCMonth()===i.getUTCMonth(),$isToday:r===d,onClick:()=>t(e),children:e.getUTCDate()},r)})})]})},d_=i`
  100% {
    transform: translateX(100%);
  }
`,e1=e.div`
  position: relative;
  overflow: hidden;

  background: ${T.gray200};

  &::after {
    content: "";

    position: absolute;
    inset: 0;

    transform: translateX(-100%);
    background: linear-gradient(
      90deg,
      transparent,
      rgb(from ${T.gray050} r g b / 70%),
      transparent
    );

    animation: ${d_} 1.4s ${w.easeInOut} infinite;
  }
`,t1=({width:e=`100%`,height:t=16,borderRadius:n=4,className:r})=>$.jsx(e1,{"aria-hidden":`true`,className:r,style:{borderRadius:n,height:t,width:e}}),n1=async e=>{let t=await m(d(`/api/calendars`),{signal:e});if(!t.ok)throw Error(`Failed to fetch calendars`);return t.json()},r1=()=>{let[e,t]=P.useState([]),[n,r]=P.useState(null),[i,a]=P.useState(!1),o=P.useCallback(async e=>{a(!0),r(null);try{let n=await n1(e);t(n)}catch(e){if(e instanceof DOMException&&e.name===`AbortError`)return;r(e instanceof Error?e:Error(`Failed to fetch calendars`))}finally{a(!1)}},[]);return P.useEffect(()=>{let e=new AbortController;return o(e.signal),()=>{e.abort()}},[o]),{data:e,error:n,isPending:i,refetch:o}},i1=e.div`
  padding: 0;
`,a1=e.div`
  display: flex;
  flex-direction: column;
`,o1=e.hr`
  width: 100%;
  margin: 16px 0;
  border: 0;
  border-top: 1px solid var(--border-hairline);
`,s1=e.ul`
  display: flex;
  flex-direction: column;
  gap: 6px;

  margin: 0;
  padding: 0;

  list-style: none;
`,c1=e.li`
  margin: 0;
`,l1=e.label`
  display: flex;
  align-items: center;
  gap: 9px;

  padding: 0;

  border-radius: 4px;

  color: ${T.gray800};
  cursor: pointer;
`,u1=e.input`
  position: absolute;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);

  &:focus-visible + span {
    outline: 2px solid var(--focus-ring-color, var(--link-color));
    outline-offset: 2px;
  }

  &:checked + span {
    border: 1px solid var(--calendar-color);
  }

  &:checked + span:after {
    opacity: 1;
  }
`,d1=e.span`
  position: relative;

  width: 15px;
  height: 15px;

  border: 1px solid var(--calendar-color);
  border-radius: 50%;
  background-color: var(--calendar-color);

  &:after {
    content: "";

    position: absolute;
    top: 50%;
    left: 50%;

    width: 4px;
    height: 7px;

    border: solid var(--calendar-color-contrast);
    border-width: 0 2px 2px 0;

    opacity: 0;
    transform: translate(-50%, -60%) rotate(45deg);
  }
`,e0=e.span`
  font-size: 13px;

  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
`,t0=e.div`
  display: flex;
  flex-direction: column;
  gap: 8px;
`,n0=e.div`
  font-size: 13px;
  color: var(--fg-error, var(--error-color));
`,r0=({hiddenCalendarIds:e,onToggleCalendar:t})=>{let{data:n,error:r,isPending:i}=r1(),a=new Set(e),o=i&&n.length===0;return $.jsxs(i1,{children:[o&&$.jsxs(t0,{children:[$.jsx(t1,{height:16}),$.jsx(t1,{height:16}),$.jsx(t1,{height:16})]}),!o&&r&&$.jsx(n0,{children:r.message}),!o&&!r&&$.jsx(s1,{children:n.map(e=>$.jsx(c1,{children:$.jsxs(l1,{style:{"--calendar-color":e.color.base,"--calendar-color-contrast":e.color.contrast},children:[$.jsx(u1,{type:`checkbox`,checked:!a.has(e.id),onChange:()=>t(e.id)}),$.jsx(d1,{}),$.jsx(e0,{children:e.title})]})},e.id))})]})},i0=()=>{let e=document.querySelector(`[data-sidebar-root]`),t=document.querySelector(`[data-ai-create-root]`),{isSolspaceAiConnected:n,canEditEvents:r,currentDay:i}=l(),{hiddenCalendarIds:a,toggleCalendarVisibility:o}=lp(),s=P.useRef(null),[c,u]=P.useState(null),[d,p]=P.useState(()=>new Date(i)),[m,h]=P.useState(null),g=P.useCallback(e=>{u(()=>e)},[]),_=P.useCallback(e=>{c?.(e)},[c]);return $.jsx(f,{children:$.jsxs(lg.Provider,{value:{applyAiDraft:_},children:[$.jsx(cg,{hiddenCalendarIds:a,registerApplyAiDraft:g,selectedDate:d,onDateChange:p,miniDateSelection:m,onMiniDateSelectionHandled:()=>h(null)}),t&&np.createPortal($.jsx(e_,{buttonRef:s,isSolspaceAiConnected:n,canEditEvents:r}),t),e&&np.createPortal($.jsxs(a1,{children:[$.jsx(r0,{hiddenCalendarIds:a,onToggleCalendar:o}),$.jsx(o1,{}),$.jsx(u_,{selectedDate:d,onDateSelect:e=>{p(e),h(e)}})]}),e)]})})},a0=document.getElementById(`calendar-overview`),o0=a0.querySelector(`[data-root]`),s0=a0.querySelector(`[data-config]`),c0=JSON.parse(s0?.textContent||`{}`);rp.createRoot(o0).render($.jsx(c,{config:c0,children:$.jsx(function({basename:e,children:t,useTransitions:n,window:r}){let i=N.useRef();i.current??(i.current=cr({window:r,v5Compat:!0}));let a=i.current,[o,s]=N.useState({action:a.action,location:a.location}),c=N.useCallback(e=>{n===!1?s(e):N.startTransition(()=>s(e))},[n]);return N.useLayoutEffect(()=>a.listen(c),[a,c]),N.createElement(cl,{basename:e,children:t,location:o.location,navigationType:o.action,navigator:a,useTransitions:n})},{basename:d(`/`,!1),children:$.jsx(function({children:e,location:t}){return function(e,t){return oc(e,t)}(ll(e),t)},{children:$.jsxs(sl,{path:`/`,element:$.jsx(tp,{}),children:[$.jsx(sl,{index:!0,element:$.jsx(i0,{})}),$.jsx(sl,{path:`overview`,element:$.jsx(i0,{})}),$.jsx(sl,{path:`:year/:month/:day/:view?`,element:$.jsx(i0,{})})]})})})}));