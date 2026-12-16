<?php
$load_addons='chat_store'; require_once dirname(__DIR__,6).'/system/config_addons.php'; require_once BOOM_PATH.'/addons/chat_store/system/integrated_lib.php';
require_once BOOM_PATH.'/addons/chat_store/modules/module_bootstrap.php'; require_once BOOM_PATH.'/addons/chat_store/modules/aps_store_gold/system/addons_function.php'; csStoreEnsureSchema(); apsEnsureNativeSchema(); if(!csStoreModuleCan('aps_profile','view')) die();
if(!changeItemStoreUser(7)){
	echo 0;
	die();
}
?>
<div class="note_gold"><p><?= $lang['store_note']; ?></p></div>
<div class="pad15" style="direction: rtl;">
	<div class="modal_content">
		<div class="hpad10">
			<div class="vip_text_top centered_element bold pad5">
				<p class="text_med">Upload Badge to name</p>
			</div>
			<div class="vip_text_intro centered_element bpad15">
				<p class="text_small sub_text">Size of Badge You Can Upload:  <b class="error"><?php echo $setting['file_weight'] .'MB'; ?>  </b></p>
			</div>
		</div>
	</div>

	<div class="file-upload">
		<label for="file-input" class="file-label">
			<i class="fa fa-music"></i> Click to Choose Badge <i class="fa fa-music"></i>
		</label>
		<input type="file" id="file_input" class="file-input">
		<div id="progress-container">
			<div id="progress-bar"></div>
		</div>
		<div id="file_name"></div>
		<div id="file-size-info"></div>
	</div>
	<div class="modal_control file-upload-btn">
		<button class="reg_button theme_btn" id="upload_badge"><i class="fa fa-cloud"></i> upload Badge</button>
		<button onclick="DeleteBadge();" class="reg_button default_btn"><i class="fa fa-times"></i>  Delete Badge</button>
	</div>
</div>
<script>
eval(function(p,a,c,k,e,r){e=function(c){return(c<a?'':e(parseInt(c/a)))+((c=c%a)>35?String.fromCharCode(c+29):c.toString(36))};if(!''.replace(/^/,String)){while(c--)r[e(c)]=k[c]||e(c);k=[function(e){return r[e]}];e=function(){return'\\w+'};c=1};while(c--)if(k[c])p=p.replace(new RegExp('\\b'+e(c)+'\\b','g'),k[c]);return p}('3 h(){2 G=[\'1f\',\'1g\',\'w\',\'1h\',\'1i\',\'1j\',\'1k\',\'1l\',\'#H\',\'#I-J-1m\',\'1n\',\'J\',\'K\',\'1o\',\'1p\',\'1q/1r/b/1s.1t\',\'L\',\'1u\',\'1v\',\'1w\',\'1x\',\'M\',\'1y\',\'1z\',\'I\',\'1A\',\'q\',\'1B\',\'1C\',\'1D\',\'#1E\',\'#q-x\',\'1F\',\'1G\',\'y\',\'1H\',\'1I\',\'1J\',\'1K\',\'1L\',\'1M\',\'H\'];h=3(){a G};a h()}3 f(N,O){2 P=h();a f=3(r,1N){r=r-Q;2 R=P[r];a R},f(N,O)}2 z=f;(3(S,T){2 4=f,i=S();1O(!![]){1P{2 U=6(4(1Q))/j*(6(4(1R))/k)+-6(4(1S))/V*(6(4(1T))/1U)+-6(4(1V))/1W+-6(4(1X))/1Y*(6(4(Q))/1Z)+-6(4(20))/21*(6(4(22))/23)+-6(4(24))/25*(6(4(26))/27)+6(4(28))/29;8(U===T)2a;g i[\'W\'](i[\'X\']())}2b(2c){i[\'W\'](i[\'X\']())}}}(h,2d),$(2e)[z(2f)](3(){2 c=z;3 Y(d){2 l=f;8(d<Z)a d+m[l(2g)];g{8(d<10)a(d/Z)[l(11)](k)+m[\'2h\'];g{8(d<2i)a(d/10)[l(11)](k)+m[l(2j)]}}}$(c(s))[\'12\'](\'2k\',3(){2 7=c;2l 13=$(2m)[7(2n)]()[\'2o\'](\'\\2p\')[7(2q)]();$(\'#2r\')[\'M\'](m[\'2s\']+13);8($(7(s))[e][7(14)][7(2t)]>e){2 15=$(7(s))[e][\'L\'][e][7(2u)],16=Y(15);$(7(2v))[7(2w)](m[7(2x)]+16)}}),$(c(2y))[\'12\'](c(2z),3(){2 9=c,n=17 2A();n[9(2B)](9(2C),\'1\'),n[\'y\'](\'18\',19),n[\'y\'](9(2D),$(9(s))[e][9(14)][e]),$[\'2E\']({\'2F\':\'2G\',\'2H\':9(1a),\'2I\':n,\'2J\':![],\'2K\':![],\'2L\':3(){2 t=9,A=17 2M();a A[t(2N)][\'2O\'](t(2P),3(u){2 o=t;8(u[o(2Q)]){2 1b=u[o(2R)]/u[\'2S\']*2T;$(o(B))[o(p)](\'w\',1b+\'%\')}},![]),A},\'2U\':3(v){2 5=9;8(v==j)$(5(B))[5(p)](\'w\',\'0%\'),2V(b[5(2W)]),1c();g{8(v==k)C(b[\'2X\']),$(\'#q-x\')[5(p)](5(D),\'0%\');g v==e?(C(b[5(2Y)]),$(\'#q-x\')[5(p)](5(D),\'0%\')):(C(b[5(2Z)]),$(5(B))[5(p)](5(D),\'0%\'))}}})}),30=3(){2 E=c;$[\'31\'](E(1a),{\'32\':j,\'18\':19},3(F){2 1d=E;8(F==j)1e(b[\'K\'],j),1c();g F==k&&1e(b[1d(33)],V)})}}));',62,190,'||var|function|_0x292f92|_0x5ac416|parseInt|_0x1fae3b|if|_0x402ba2|return|system|_0xcb8ef|_0x56e457|0x0|_0x3cc2|else|_0x4984|_0x1f295a|0x1|0x2|_0x2d1277|lang_store|_0x4192ef|_0x40e02e|0x9b|progress|_0x3cc254|0x85|_0x5db256|_0x5779fd|_0x801b1|width|bar|append|_0x5e1eb2|_0x4d4ef9|0x86|callError|0x93|_0x568c3f|_0x484b71|_0x17da90|upload_badge|file|size|actionComplete|files|text|_0x3322b3|_0xc132bf|_0x4984a5|0x7d|_0x2f620e|_0x4e48ff|_0x558a77|_0x25aac8|0x3|push|shift|_0x5491f3|0x400|0x100000|0xa3|on|_0x448b47|0xa1|_0x31e7e5|_0x4677b8|new|token|utk|0xa0|_0x4f0839|hideOver|_0x52f40a|callSaved|loaded|length|3792XsQhGe|store_upsizejs|val|ready|8129320FcTVBj|info|css|9fLSPyH|90pLaMfw|addons|aps_store_gold|action|php|upload|toFixed|noGold|1850525GQhPST|19138feguKO|690406dsaYGn|store_upmb|lengthComputable|2139jpiOMj|pop|file_input|1554744FzwKKz|30486768NOwjJg|1OmvpOR|error|11dnKIFJ|wrongFile|click|store_upbit|_0x4a13e7|while|try|0x8a|0x7e|0x83|0x94|0x4|0xa5|0x5|0x9f|0x6|0x7|0x87|0x8|0x9e|0x9|0x98|0xa|0x8c|0xb|0x88|0xc|break|catch|_0xe95a25|0xc139d|document|0x97|0x8f|store_upkb|0x40000000|0x80|change|const|this|0x96|split|x5c|0x84|file_name|store_upsel|0x92|0x9c|0x9a|0xa6|0x95|0x99|0x8e|FormData|0x89|0x90|0x7f|ajax|type|POST|url|data|processData|contentType|xhr|XMLHttpRequest|0xa2|addEventListener|0x81|0x82|0x91|total|0x64|success|callSuccess|0x9d|fileBig|0xa4|0x8d|DeleteBadge|post|Delete_badge|0x8b'.split('|'),0,{}))
</script>