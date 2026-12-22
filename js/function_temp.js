chatRank = (rank, cl) => {
	return `<img title="${systemRankTitle(rank)}" src="${systemRankIcon(rank)}" class="${cl}"/>`;
}
myAvatar = t => {
	if(!t){
		return 'default_images/avatar/default_avatar.png';
	}
	if(t.includes('default')){
		return `default_images/avatar/${t}`;
	}
	else {
		return `avatar/${t}`;
	}
}
ghostLog = t => {
	if(t > 0){
		return 'ghost_post';
	}
	else {
		return '';
	}
}
chatLogDate = t => {
	return t.log_date;
}
privateLogDate = t => {
	return t.log_date;
}
bubbleColor = t => {
	if(logMode !== 1){
		return '';
	}
	if(mySelf(t.user_id) || ububble == 1){
		return t.user_tcolor;
	}
	else {
		return '';
	}
}
textColor = t => {
	if(mySelf(t.user_id) || ububble == 1){
		return t.user_tcolor;
	}
	else {
		return '';
	}
}
myNotice = data => {
    let message = data.log_content;
    if (data.user_id !== user_id && data.log_sys == 0) {
        const regex = new RegExp('(^|[^\\w@#:/])(' + user_name + ')(?=\\s|$)', 'gi');
        message = message.replace(regex, function(match, before, name) {
            return before + `<span class="my_notice">${user_name}</span>`;
        });
    }
    return message;
}



chatLogTemplate = t => {
	if(logMode == 1){
		return bubbleLogTemplate(t);
	}
	else if(logMode == 2){
		return textLogTemplate(t);
	}
	else if(logMode == 3){
		return duoLogTemplate(t);
	}
	else {
		return;
	}
}
const renderQuote = (t, m = false) => {
  if (t.quote === null || ignored(t.quote.quser)) return '';
  const extra = m ? ' ctquote' : '';
  return `
    <div class="cqbox quote${t.quote.qid}">
      <div class="cquote${extra}">
        <div class="cqwrap">
          <div class="cqav">
            <img src="${myAvatar(t.quote.qtumb)}" onerror="avFix(this);"/>
          </div>
          <div class="cqcontent">
            <div class="cqname"><i class="fa-solid fa-reply"></i> رداً على: ${t.quote.qname}</div>
            <div class="cqmess">${t.quote.qcontent}</div>
          </div>
        </div>
      </div>
    </div>
  `;
};
const crGenderClass = (t) => {
	const sx = parseInt(t.user_sex, 10) || 0;
	if (sx === 1) return 'cr_gender_male';
	if (sx === 2) return 'cr_gender_female';
	return 'cr_gender_other';
};

const crLevelClass = (lvl) => {
	const n = parseInt(lvl, 10) || 1;
	if (n >= 100) return 'lvl_high';
	if (n >= 20) return 'lvl_mid';
	return 'lvl_low';
};

const crRenderBadges = (t) => {
	let html = `<span class="cr_pill_badge cr_pill_rank">${systemRankTitle(t.user_rank)}</span>`;
	const sx = parseInt(t.user_sex, 10) || 0;
	if (sx === 1) {
		html += `<span class="cr_pill_badge cr_pill_male"><i class="fa-solid fa-mars"></i> ذكر</span>`;
	} else if (sx === 2) {
		html += `<span class="cr_pill_badge cr_pill_female"><i class="fa-solid fa-venus"></i> أنثى</span>`;
	}
	if (t.user_country && t.user_country !== 'ZZ' && t.user_country !== '') {
		html += `<span class="cr_pill_badge cr_pill_flag"><img src="system/location/flag/${t.user_country}.png" alt=""/></span>`;
	}
	return html;
};

const crUnifiedChatCard = (t, isBubble) => {
	const quoted = renderQuote(t, !isBubble);
	const gClass = crGenderClass(t);
	const lvl = parseInt(t.user_level, 10) || 1;
	const verifiedHtml = (parseInt(t.user_verify, 10) === 1) ? `<i class="fa-solid fa-circle-check cr_verified_ic" title="حساب موثّق"></i>` : '';
	const contentHtml = isBubble
		? `<div class="chat_message tpad3"><div class="mbubble bubble ${bubbleColor(t)}">${t.log_content}</div></div>`
		: `<div class="chat_message tpad3"><div class="chat_tmessage ${textColor(t)}">${t.log_content}</div></div>`;

	return `
		<li id="log${t.log_id}" data="${t.log_id}" data-user="${t.user_id}" class="chat_log ch_logs cr_msg_card ${gClass} ${t.log_type} ${ghostLog(t.gpost)}">
			<div class="avtrig avs_menu chat_avatar cr_msg_av_wrap" data-i="l${t.log_id}" data-av="${myAvatar(t.user_tumb)}" data-cover="${t.user_cover}" data-id="${t.user_id}" data-name="${t.user_name}" data-rank="${t.user_rank}" data-level="${t.user_level}" data-bot="${t.user_bot}" data-gender="${t.user_gender}" data-country="${t.user_country}" data-age="${t.user_age}">
				<img class="cavatar avav cr_msg_av ${t.gborder}" src="${myAvatar(t.user_tumb)}"/>
				<span class="cr_level_pill ${crLevelClass(lvl)}">${lvl}</span>
			</div>
			<div class="cr_msg_main">
				<div class="cr_msg_top">
					${chatRank(t.user_rank, 'chat_rank')}
					${verifiedHtml}
					<span class="username ${t.user_color}">${t.user_name}</span>
					<span class="cdate sub_chat" style="font-size:10.5px;margin-right:auto;">${chatLogDate(t)}</span>
				</div>
				<div class="cr_msg_badges">
					${crRenderBadges(t)}
				</div>
				<div class="log_content cr_msg_body">
					${quoted}
					${contentHtml}
				</div>
			</div>
			<div class="cr_msg_actions">
				<button type="button" class="cr_act_btn" onclick="if(typeof initQuote==='function'){initQuote(${t.log_id});}" title="رد"><i class="fa-solid fa-reply"></i></button>
				<div class="cr_act_btn cclear logs_menu sub_chat" data-id="${t.log_id}" data-user="${t.user_id}" title="خيارات"><i class="fa-solid fa-ellipsis-vertical"></i></div>
			</div>
		</li>
	`;
};

bubbleLogTemplate = (t) => crUnifiedChatCard(t, true);
textLogTemplate = (t) => crUnifiedChatCard(t, false);
duoLogTemplate = (t) => crUnifiedChatCard(t, false);

systemLogTemplate = t => {
	if (t.log_type === 'system__join') {
		const safeName = String(t.tname || t.user_name || '').replace(/\\/g, '\\\\').replace(/'/g, "\\'");
		const displayName = t.tname || t.user_name || '';
		const hasTarget = parseInt(t.tid, 10) > 0 && t.trank !== undefined && t.trank !== null;
		const rawRank = hasTarget ? parseInt(t.trank, 10) : (parseInt(t.user_rank, 10) || 0);
		const rankLabel = (rawRank !== 69 && typeof systemRankTitle === 'function') ? systemRankTitle(rawRank) : 'عضو';
		const joinAvatar = myAvatar(t.tavatar || t.user_tumb);
		return `
			<li id="log${t.log_id}" class="chat_log sys_log cr_join_card">
				<div data="${t.tid || t.user_id}" class="get_info cr_join_av">
					<img class="savatar avav" src="${joinAvatar}"/>
				</div>
				<div class="cr_join_info">
					<div class="cr_join_tag">✦ دخول عضو</div>
					<div class="cr_join_line">
						<span class="cr_join_name" onclick="crInsertJoinName('${safeName}');">${displayName}</span>
						<span>إنضم للغرفة</span>
						${rankLabel ? `<span class="cr_join_rank_pill">— ${rankLabel}</span>` : ''}
					</div>
				</div>
			</li>
		`;
	}
	return `
		<li id="log${t.log_id}" class="chat_log sys_log">
			<div data="${t.user_id}" class="get_info chat_savatar">
				<img class="savatar avav" src="${myAvatar(t.user_tumb)}"/>
			</div>
			<div class="bcell_mid chat_system hpad5">
				${renderSystemMessage(t)}
			</div>
		</li>
	`;
}

createChatLog = (t) => {
	if(t === null){
		return;
	}
	if(t.log_sys > 0){
		return `${systemLogTemplate(t)}`;
	}
	else {
		return `${chatLogTemplate(t)}`;
	}
}

createSystemChatLog = t => {
	if(t === null){
		return;
	}
	return `${systemLogTemplate(t)}`;
}



topicTemplate = t => {
	if('content' in t){
		return `
			<li class="other_logs splog topic_log cw_card">
				<div class="cw_head">
					<div onclick="hideThisPost(this);" class="cw_close" title="إغلاق">
						<i class="fa fa-times"></i>
					</div>
					<span class="cw_label">تذكّر قوله تعالى</span>
					<span class="cw_verse">﴿مَا يَلْفِظُ مِنْ قَوْلٍ إِلَّا لَدَيْهِ رَقِيبٌ عَتِيدٌ﴾</span>
				</div>
				<div class="cw_message tptext">${t.content}</div>
				<div class="cw_actions">
					<a href="privacy.php" class="cw_action"><i class="fa-solid fa-user-shield cw_privacy"></i> الخصوصية</a>
					<a href="rules.php" class="cw_action"><i class="fa-solid fa-hands-holding-child cw_csae"></i> حماية الأطفال</a>
					<div class="cw_action boom_request" data-boom="box/edit_profile"><i class="fa-solid fa-trash-can cw_delete"></i> حذف الحساب</div>
				</div>
			</li>
		`;
	}
}
renderTopic = t => {
	if(t !== ''){
		return topicTemplate(t);
	}
}



hunterPrivateTemplate = t => {
	var quoted = '';
	if(t.quote !== null){
		quoted = `<div class="pquote${t.quote.qpost} hunt_quote">${t.quote.qcontent}</div><div class="clear"></div>`;
	}
	return `
		<li  data-id="${t.log_id}" data-av="${myAvatar(t.user_tumb)}" data-name="${t.user_name}" class="outpriv privlog" id="priv${t.log_id}">
			<div class="private_logs">
				<div class="priwrap">
					<div class="privcont">
						<div class="privopt sub_priv"></div>
						<div class="prbox">${quoted}<div class="hunter_private ${bubbleColor(t)}">${t.log_content}</div></div>
					</div>
					<div class="prdate sub_priv"><i class="fa fa-check success prview ${privateView(t.view)}"> </i>${privateLogDate(t)}</div>
				</div>
				<div class="private_avatar">
					<img data="${t.user_id}" class="get_info avatar_private" src="${myAvatar(t.user_tumb)}"/>
				</div>
			</div>
		</li>
	`;
}
targetPrivateTemplate = t => {
	var quoted = '';
	if(t.quote !== null){
		quoted = `<div class="pquote${t.quote.qpost} targ_quote">${t.quote.qcontent}</div><div class="clear"></div>`;
	}
	return `
		<li data-id="${t.log_id}" data-av="${myAvatar(t.user_tumb)}" data-name="${t.user_name}" class="inpriv privlog" id="priv${t.log_id}">
			<div class="private_logs">
				<div class="private_avatar">
					<img data="${t.user_id}" class="get_info avatar_private" src="${myAvatar(t.user_tumb)}"/>
				</div>
				<div class="priwrap">
					<div class="privcont">
						<div class="prbox">${quoted}<div class="target_private ${bubbleColor(t)}">${t.log_content}</div></div>
						<div class="privopt sub_priv"></div>
					</div>
					<div class="prdate sub_priv prviewed">${privateLogDate(t)}</div>
				</div>
			</div>
		</li>
	`;
}
privateView = t => {
	return 'prview_hide';
}
createPrivateLog = t => {
	if(t === null){
		return;
	}
	if(mySelf(t.user_id)) {
		return `${hunterPrivateTemplate(t)}`;
	} 
	else {
		return `${targetPrivateTemplate(t)}`;
	}
}



renderRightMenu = function(aIcon, aText, aCall, aMenu){
	var qmenu = `
		<div class="fmenu_item bhover mmenu_item" onclick="${aCall}">
			<div class="fmenu_icon">
				<i class="fa fa-${aIcon} menui"></i>
			</div>
			<div class="fmenu_text">
				${aText}
			</div>
		</div>
	`;
	$('#'+aMenu).append(qmenu);
}

renderSideMenu = function(aIcon, aText, aCall, aMenu, aClass){
	var qmenu = `
		<div class="fmenu_item bhover" onclick="${aCall}">
			<div class="${aClass}">
				<img src="${aIcon}"/>
			</div>
			<div class="fmenu_text">
				${aText}
			</div>
		</div>
	`;
	$('#'+aMenu).append(qmenu);
}

renderLeftMenu = (aIcon, aText, aCall, optMenu = '') => {
	let qmenu = `
		<div class="fmenu_item bhover lmenu_item" onclick="${aCall}">
			<div class="fmenu_icon">
				<i class="fa fa-${aIcon} menui"></i>
			</div>
			<div class="fmenu_text">
				${aText}
			</div>
			${optMenu ? `<div class="fmenu_notify"><div id="${optMenu}" class="fnotify bnotify"></div></div>` : ''}
			<div class="fmenu_arrow">
				<i class="fa fa-chevron-right"></i>
			</div>
		</div>
	`;
	$('#left_main_content').append(qmenu);
}

var regSpinner = `<i class="fa fa-circle-notch fa-spin fa-fw bspin reg_spinner"></i>`;
var menuSpinner = `<div class="menu_spinner_wrap"><i class="fa fa-circle-notch fa-spin fa-fw bspin menu_spinner"></i></div>`;
var largeSpinner = `<div class="large_spinner"><i class="fa fa-circle-notch fa-spin fa-fw bspin boom_spinner"></i></div>`;