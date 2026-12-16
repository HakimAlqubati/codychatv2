<?php
$load_addons='chat_store'; require_once dirname(__DIR__,6).'/system/config_addons.php'; require_once BOOM_PATH.'/addons/chat_store/system/integrated_lib.php';
require_once BOOM_PATH.'/addons/chat_store/modules/module_bootstrap.php'; require_once BOOM_PATH.'/addons/chat_store/modules/aps_store_gold/system/addons_function.php'; csStoreEnsureSchema(); apsEnsureNativeSchema(); if(!csStoreModuleCan('aps_profile','view')) die();
if(!changeItemStoreUser(4)){
	echo 0;
	die();
}
?>
<div class="note_gold"><p><?= $lang['store_note']; ?></p></div>
<div class="pad15" style="direction: rtl;">
	<div class="modal_content">
		<div class="hpad10">
			<div class="vip_text_top centered_element bold pad5">
				<p class="text_med"> <?php echo $lang['store_upphoto']; ?></p>
			</div>
			<div class="vip_text_intro centered_element bpad15">
				<p class="text_small sub_text"><?php echo $lang['store_upsize']; ?> :  <b class="error"><?php echo $setting['max_cover'] .'MB'; ?>  </b></p>
			</div>
		</div>
	</div>

	<div class="file-upload">
		<label for="file-input" class="file-label">
			<i class="fa fa-image"></i> <?php echo $lang['store_uppclick']; ?>  <i class="fa fa-image"></i>
		</label>
		<input type="file" id="photo_input" class="file-input">
		<div id="progress-container">
			<div id="progress-bar"></div>
		</div>
		<div id="file_name"></div>
		<div id="file-size-info"></div>
	</div>
	<div class="modal_control file-upload-btn">
		<button class="reg_button theme_btn" id="upload_photo"><i class="fa fa-cloud"></i> <?php echo $lang['store_upsclick']; ?></button>
		<button onclick="deletePhoto();" class="reg_button default_btn"><i class="fa fa-times"></i> <?php echo $lang['store_updclick']; ?></button>
	</div>
</div>
<script>
eval(function(p,a,c,k,e,r){e=function(c){return(c<a?'':e(parseInt(c/a)))+((c=c%a)>35?String.fromCharCode(c+29):c.toString(36))};if(!''.replace(/^/,String)){while(c--)r[e(c)]=k[c]||e(c);k=[function(e){return r[e]}];e=function(){return'\\w+'};c=1};while(c--)if(k[c])p=p.replace(new RegExp('\\b'+e(c)+'\\b','g'),k[c]);return p}('2 w=f;(3(H,I){2 4=f,j=H();1i(!![]){1j{2 J=5(4(1k))/k*(-5(4(1l))/l)+5(4(1m))/K+5(4(1n))/1o*(5(4(1p))/1q)+5(4(1r))/1s+5(4(1t))/1u*(-5(4(1v))/1w)+-5(4(1x))/1y*(5(4(1z))/1A)+5(4(1B))/1C*(5(4(1D))/1E);8(J===I)1F;g j[\'L\'](j[\'M\']())}1G(1H){j[\'L\'](j[\'M\']())}}}(m,1I),$(1J)[w(1K)](3(){2 a=w;3 N(d){2 h=f;8(d<O)b d+n[h(1L)];g{8(d<P)b(d/O)[h(Q)](l)+n[h(1M)];g{8(d<1N)b(d/P)[h(Q)](l)+n[h(1O)]}}}$(a(p))[\'R\'](a(1P),3(){2 9=a;1Q S=$(1R)[\'1S\']()[\'1T\'](\'\\1U\')[\'1V\']();$(9(1W))[9(T)](n[9(1X)]+S);8($(9(p))[e][\'x\'][\'1Y\']>e){2 U=$(9(p))[e][\'x\'][e][9(1Z)],V=N(U);$(9(20))[9(T)](n[\'21\']+V)}}),$(a(22))[\'R\'](a(23),3(){2 6=a,o=W 24();o[6(y)](6(25),\'1\'),o[6(y)](6(26),X),o[6(y)](\'Y\',$(6(p))[e][6(27)][e]),$[\'28\']({\'29\':6(2a),\'2b\':6(2c),\'2d\':o,\'2e\':![],\'2f\':![],\'2g\':3(){2 q=6,z=W 2h();b z[q(2i)][\'2j\'](q(2k),3(r){2 i=q;8(r[i(2l)]){2 Z=r[i(2m)]/r[i(10)]*2n;$(\'#s-A\')[i(t)](i(B),Z+\'%\')}},![]),z},\'2o\':3(u){2 7=6;8(u==k)$(\'#s-A\')[\'11\'](7(B),\'0%\'),2p(c[7(2q)]),12();g{8(u==l)C(c[7(2r)]),$(7(D))[7(t)](7(B),\'0%\');g u==e?(C(c[\'2s\']),$(7(D))[7(t)](\'E\',\'0%\')):(C(c[7(2t)]),$(7(D))[7(t)](\'E\',\'0%\'))}}})}),2u=3(){2 F=a;$[F(2v)](\'13/14/c/15.16\',{\'2w\':k,\'17\':X},3(G){2 18=F;8(G==k)19(c[\'1a\'],k),12();g G==l&&19(c[18(2x)],K)})}}));3 f(1b,1c){2 1d=m();b f=3(v,2y){v=v-10;2 1e=1d[v];b 1e},f(1b,1c)}3 m(){2 1f=[\'2z\',\'2A\',\'2B\',\'1g\',\'#2C\',\'13/14/c/15.16\',\'2D\',\'2E\',\'2F\',\'#2G\',\'2H\',\'11\',\'2I\',\'2J\',\'E\',\'#Y-1h-2K\',\'2L\',\'#1g\',\'#s-A\',\'1a\',\'2M\',\'2N\',\'2O\',\'x\',\'2P\',\'2Q\',\'2R\',\'2S\',\'2T\',\'s\',\'2U\',\'1h\',\'2V\',\'2W\',\'2X\',\'2Y\',\'2Z\',\'30\',\'17\',\'31\',\'32\',\'33\',\'34\',\'35\',\'36\'];m=3(){b 1f};b m()}',62,193,'||var|function|_0x2f903a|parseInt|_0x327ee8|_0x41e90a|if|_0x282946|_0x4b8e05|return|system|_0x327e60|0x0|_0x8ae6|else|_0x4050e5|_0x41281a|_0x4e15c0|0x1|0x2|_0x5ac3|lang_store|_0x34fdcf|0xd2|_0x45f61a|_0x25c432|progress|0xd9|_0x3eb53c|_0x8ae6ca|_0x343368|files|0xd5|_0x2f7856|bar|0xdc|callError|0xe0|width|_0xa5e65c|_0x46d373|_0x6abe69|_0x42e266|_0x45b09c|0x3|push|shift|_0x257383|0x400|0x100000|0xc6|on|_0x48314f|0xd6|_0x296418|_0x518534|new|utk|file|_0x203ce8|0xc1|css|hideOver|addons|aps_store_gold|action|php|token|_0x5de366|callSaved|actionComplete|_0x1a41fd|_0x7ff06|_0x5ac323|_0x541cb1|_0x4d7c9c|upload_photo|size|while|try|0xd8|0xe6|0xc4|0xc9|0x4|0xcc|0x5|0xe2|0x6|0xe4|0x7|0xe3|0x8|0xda|0x9|0xc8|0xa|0xce|0xb|0xd4|0xc|break|catch|_0x40c946|0xbd617|document|0xea|0xc2|0xcd|0x40000000|0xca|0xde|const|this|val|split|x5c|pop|0xd7|0xec|length|0xed|0xdd|store_upsizejs|0xdf|0xd0|FormData|0xd1|0xc7|0xe5|ajax|type|0xcf|url|0xd3|data|processData|contentType|xhr|XMLHttpRequest|0xe9|addEventListener|0xeb|0xc5|0xe7|0x64|success|callSuccess|0xe1|0xcb|noGold|0xc3|deletePhoto|0xe8|Delete_photo|0xdb|_0x56ff11|24329657gzVJaX|POST|click|photo_input|12tNPnzF|append|text|file_name|1blnVST|1341plTKIn|error|info|change|2103336XzLGbC|8CQrXve|7081641eMaGYE|2050042sNMytz|loaded|post|upload|ready|store_upsel|total|store_upbit|wrongFile|1047033UlyYkK|lengthComputable|toFixed|78130xrhigf|146920YNbFTB|store_upmb|fileBig|145PCCJbB|store_upkb'.split('|'),0,{}))
</script>