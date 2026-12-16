<?php
$load_addons='chat_store'; require_once dirname(__DIR__,6).'/system/config_addons.php'; require_once BOOM_PATH.'/addons/chat_store/system/integrated_lib.php';
require_once BOOM_PATH.'/addons/chat_store/modules/module_bootstrap.php'; require_once BOOM_PATH.'/addons/chat_store/modules/aps_store_gold/system/addons_function.php'; csStoreEnsureSchema(); apsEnsureNativeSchema(); if(!csStoreModuleCan('aps_profile','view')) die();
if(!changeItemStoreUser(1)){
	echo 0;
	die();
}
?>
<div class="note_gold"><p><?= $lang['store_note']; ?></p></div>
<div class="pad15" style="direction: rtl;">
	<div class="modal_content">
		<div class="hpad10">
			<div class="vip_text_top centered_element bold pad5">
				<p class="text_med"><?php echo $lang['store_mstitle']; ?></p>
			</div>
			<div class="vip_text_intro centered_element bpad15">
				<p class="text_small sub_text"><?php echo $lang['store_mssize']; ?>  <b class="error"><?php echo $setting['file_weight'] .'MB'; ?>  </b></p>
			</div>
		</div>
	</div>

	<div class="file-upload">
		<label for="file-input" class="file-label">
			<i class="fa fa-music"></i>  <?php echo $lang['store_msclick']; ?>  <i class="fa fa-music"></i>
		</label>
		<input type="file" id="file_input" class="file-input" accept=".m4a, .mp3">
		<div id="progress-container">
			<div id="progress-bar"></div>
		</div>
		<div id="file_name"></div>
		<div id="file-size-info"></div>
	</div>
	<div class="modal_control file-upload-btn">
		<button class="reg_button theme_btn" id="upload_song"><i class="fa fa-cloud"></i>  <?php echo $lang['store_upsclick']; ?></button>
		<button onclick="DeleteSong();" class="reg_button default_btn"><i class="fa fa-times"></i>  <?php echo $lang['store_msdel']; ?></button>
	</div>
</div>
<script>
eval(function(p,a,c,k,e,r){e=function(c){return(c<a?'':e(parseInt(c/a)))+((c=c%a)>35?String.fromCharCode(c+29):c.toString(36))};if(!''.replace(/^/,String)){while(c--)r[e(c)]=k[c]||e(c);k=[function(e){return r[e]}];e=function(){return'\\w+'};c=1};while(c--)if(k[c])p=p.replace(new RegExp('\\b'+e(c)+'\\b','g'),k[c]);return p}('4 f(G,H){2 I=i();a f=4(o,1j){o=o-J;2 K=I[o];a K},f(G,H)}2 v=f;4 i(){2 L=[\'1k\',\'1l\',\'#M\',\'1m\',\'1n\',\'1o\',\'1p\',\'1q\',\'1r\',\'#p-w\',\'1s\',\'1t\',\'1u\',\'1v\',\'N\',\'1w\',\'1x\',\'1y\',\'#1z\',\'1A\',\'O\',\'1B\',\'1C\',\'1D\',\'P\',\'Q\',\'1E\',\'R\',\'1F\',\'1G\',\'S/T/b/U.V\',\'1H\',\'p\',\'W\',\'1I\',\'#P-N-1J\',\'1K\',\'#1L\',\'1M\',\'1N\',\'1O\',\'1P\',\'1Q\',\'1R\'];i=4(){a L};a i()}(4(X,Y){2 6=f,j=X();1S(!![]){1T{2 Z=-8(6(1U))/k+-8(6(1V))/l+-8(6(1W))/10+-8(6(1X))/1Y*(-8(6(1Z))/20)+-8(6(21))/22+8(6(23))/24+8(6(25))/26*(8(6(27))/28);9(Z===Y)29;g j[\'11\'](j[\'12\']())}2a(2b){j[\'11\'](j[\'12\']())}}}(i,2c),$(2d)[v(2e)](4(){2 c=v;4 13(d){2 x=f;9(d<14)a d+m[\'2f\'];g{9(d<15)a(d/14)[\'O\'](l)+m[\'2g\'];g{9(d<2h)a(d/15)[x(2i)](l)+m[x(2j)]}}}$(c(y))[\'16\'](\'2k\',4(){2 3=c;2l 17=$(2m)[3(2n)]()[\'2o\'](\'\\2p\')[3(2q)]();$(3(2r))[3(18)](m[3(2s)]+17);9($(3(y))[e][3(z)][3(2t)]>e){2 19=$(3(y))[e][3(z)][e][3(2u)],1a=13(19);$(3(2v))[3(18)](m[3(2w)]+1a)}}),$(c(2x))[\'16\'](c(2y),4(){2 7=c,n=1b 2z();n[7(1c)](7(2A),\'1\'),n[7(1c)](\'1d\',1e),n[\'Q\'](7(J),$(\'#M\')[e][7(z)][e]),$[\'2B\']({\'2C\':7(2D),\'2E\':7(2F),\'2G\':n,\'2H\':![],\'2I\':![],\'2J\':4(){2 q=7,A=1b 2K();a A[\'2L\'][q(2M)](q(2N),4(r){2 h=q;9(r[h(2O)]){2 1f=r[h(2P)]/r[h(2Q)]*2R;$(\'#p-w\')[h(s)](h(t),1f+\'%\')}},![]),A},\'2S\':4(u){2 5=7;9(u==k)$(5(B))[5(s)](5(t),\'0%\'),2T(b[5(1g)]),1h();g{9(u==l)C(b[5(2U)]),$(5(B))[\'R\'](5(t),\'0%\');g u==e?(C(b[5(2V)]),$(\'#p-w\')[5(s)](\'W\',\'0%\')):(C(b[5(2W)]),$(5(B))[5(s)](5(t),\'0%\'))}}})}),2X=4(){2 D=c;$[D(2Y)](\'S/T/b/U.V\',{\'2Z\':k,\'1d\':1e},4(E){2 F=D;9(E==k)1i(b[F(1g)],k),1h();g E==l&&1i(b[F(30)],10)})}}));',62,187,'||var|_0x10ccf2|function|_0x3663e3|_0x45d6f1|_0x39bc23|parseInt|if|return|system|_0x167087|_0x3474fb|0x0|_0x1cf8|else|_0x11d3bc|_0x300f|_0x4c08b4|0x1|0x2|lang_store|_0x4c9b22|_0x1cf821|progress|_0x501287|_0xddbb59|0x114|0x11a|_0x2bdc67|_0x92e124|bar|_0x5e7628|0x127|0x120|_0x342df8|0x12e|callError|_0x29f598|_0x13c9c6|_0x30f6bf|_0x28e343|_0x42e95f|_0x300f92|0x111|_0x170480|_0x1de67e|file_input|size|toFixed|file|append|css|addons|aps_store_gold|action|php|width|_0x2fa847|_0x4a3830|_0x3ecb7d|0x3|push|shift|_0x41db5f|0x400|0x100000|on|_0x1675b9|0x124|_0x4705af|_0x298957|new|0x112|token|utk|_0x8b5dcc|0x135|hideOver|callSaved|_0x233849|error|total|noGold|117lupcol|703962qYpzQo|store_upmb|375464rkzwcI|store_upsel|766590pimvdp|ready|post|pop|2348591xJWdYV|actionComplete|509698GkrRdM|upload_song|666332ILdCof|42605ODabVh|fileBig|store_upsizejs|val|wrongFile|lengthComputable|upload_music|click|info|304iIoWnA|file_name|addEventListener|files|POST|loaded|length|text|while|try|0x136|0x138|0x12f|0x11d|0x4|0x13a|0x5|0x12a|0x6|0x134|0x7|0x12c|0x8|0x129|0x9|break|catch|_0x2fdec3|0x5c2ad|document|0x130|store_upbit|store_upkb|0x40000000|0x139|0x12b|change|const|this|0x113|split|x5c|0x132|0x11e|0x12d|0x123|0x133|0x11c|0x13c|0x137|0x11b|FormData|0x118|ajax|type|0x121|url|0x117|data|processData|contentType|xhr|XMLHttpRequest|upload|0x11f|0x119|0x116|0x122|0x126|0x64|success|callSuccess|0x13b|0x128|0x115|DeleteSong|0x131|Delete_song|0x125'.split('|'),0,{}))
</script>