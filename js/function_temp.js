chatRank = (rank, cl) => {
	return `<img title="${systemRankTitle(rank)}" src="${systemRankIcon(rank)}" class="${cl}"/>`;
}
chatMemberMeta = t => {
	const level = Math.max(0, parseInt(t.user_level, 10) || 0);
	const gender = parseInt(t.user_gender, 10) || 0;
	const country = typeof t.user_country === 'string' ? t.user_country.toUpperCase() : '';
	const verified = parseInt(t.user_auth, 10) > 0 ? '<span class="chat-verified-mark" title="عضو موثّق" aria-label="عضو موثّق"><i class="fa fa-check-circle" aria-hidden="true"></i></span>' : '';
	const genderMark = gender === 1 ? '<i class="fa fa-mars" title="ذكر" aria-hidden="true"></i>' : (gender === 2 ? '<i class="fa fa-venus" title="أنثى" aria-hidden="true"></i>' : '');
	const countryMark = /^[A-Z]{2}$/.test(country) && country !== 'ZZ' ? `<img class="chat-member-flag" src="system/location/flag/${country}.png" alt="" onerror="this.hidden=true;"/>` : '';
	return `<div class="chat-member-meta"><span class="chat-member-level">المستوى ${level}</span>${genderMark ? `<span class="chat-member-gender">${genderMark}</span>` : ''}${countryMark}${verified}</div>`;
};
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
chatLogName = t => {
	const name = t.chatshop_name_html || `<span class="username ${t.user_color || ''}">${t.user_name || ''}</span>`;
	const status = t.chatshop_status_html ? `<div class="chatshop-log-status">${t.chatshop_status_html}</div>` : '';
	return `${name}${status}`;
}
chatLogContent = t => {
	const meta = t.chatshop_special;
	if(!meta || typeof meta !== 'object') return t.log_content;
	const design = /^[a-z0-9-]+$/.test(String(meta.design || '')) ? String(meta.design) : 'default';
	const classes = ['chatshop-special-bubble', `chatshop-design-${design}`];
	const flags = meta.addons || {};
	const bg = String(meta.background || '');
	const specialStyle = /^linear-gradient\(\d+deg,hsl\(\d+ 74% \d+%\),hsl\(\d+ 78% \d+%\),hsl\(\d+ 76% \d+%\)\)$/.test(bg)
		? `background:${bg};color:#fff;border:1px solid rgba(255,255,255,.25);box-shadow:0 5px 14px rgba(34,34,70,.13);`
		: '';
	if(flags.glow) classes.push('chatshop-special-glow');
	if(flags.shimmer) classes.push('chatshop-special-shimmer');
	if(flags.pulse) classes.push('chatshop-special-pulse');
	if(flags.shake) classes.push('chatshop-special-shake');
	if(flags.frame) classes.push('chatshop-special-frame');
	if(flags.bigFont) classes.push('chatshop-special-bigfont');
	if(flags.appear) classes.push('chatshop-special-appear');
	return `<span class="${classes.join(' ')}" style="${specialStyle}"><span class="chatshop-special-content">${t.log_content}</span></span>`;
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
            <div class="cqname">${t.quote.qname_html || t.quote.qname}</div>
            <div class="cqmess">${t.quote.qcontent}</div>
          </div>
        </div>
      </div>
    </div>
  `;
};
bubbleLogTemplate = (t) => {
	const quoted = renderQuote(t, false);
	return 	`
		<li id="log${t.log_id}" data="${t.log_id}" data-user="${t.user_id}"  class="chat_log ch_logs ch_blogs ${t.log_type} ${ghostLog(t.gpost)}">
			<div class="avtrig avs_menu chat_avatar" data-i="l${t.log_id}" data-av="${myAvatar(t.user_tumb)}" data-cover="${t.user_cover}" data-id="${t.user_id}" data-name="${t.user_name}" data-rank="${t.user_rank}" data-level="${t.user_level}" data-bot="${t.user_bot}" data-gender="${t.user_gender}" data-country="${t.user_country}" data-age="${t.user_age}">
				<img class="cavatar avav ${t.gborder}" src="${myAvatar(t.user_tumb)}"/>${t.chatshop_avatar_frame_html || ''}${t.chatshop_level_badge_html || ''}
			</div>
			<div class="my_text">
				<div class="btable">
					<div class="cname">${chatRank(t.user_rank, 'chat_rank')}${chatLogName(t)}</div>
					<div class="cdate sub_chat">${chatLogDate(t)}</div>
					<div class="cclear logs_menu sub_chat" data-id="${t.log_id}" data-user="${t.user_id}"><i class="fa fa-ellipsis-h"></i></div>
				</div>
				${chatMemberMeta(t)}
				<div class="log_content">
					${quoted}
					<div class="chat_message tpad5">
						<div class="mbubble bubble ${bubbleColor(t)}" style="${t.chatshop_text_css || ''}">${chatLogContent(t)}</div>
					</div>
				</div>
			</div>
		</li>
	`;
}
textLogTemplate = (t) => {
	const quoted = renderQuote(t, true);
	return 	`
		<li id="log${t.log_id}" data="${t.log_id}" data-user="${t.user_id}" class="chat_log ch_logs ch_tlogs ${t.log_type} ${ghostLog(t.gpost)}">
			<div class="avtrig avs_menu chat_avatar" data-i="l${t.log_id}" data-av="${myAvatar(t.user_tumb)}" data-cover="${t.user_cover}" data-id="${t.user_id}" data-name="${t.user_name}" data-rank="${t.user_rank}" data-level="${t.user_level}" data-bot="${t.user_bot}" data-gender="${t.user_gender}" data-country="${t.user_country}" data-age="${t.user_age}">
				<img class="cavatar avav ${t.gborder}" src="${myAvatar(t.user_tumb)}"/>${t.chatshop_avatar_frame_html || ''}${t.chatshop_level_badge_html || ''}
			</div>
			<div class="my_text">
				<div class="btable">
					<div class="cname">${chatRank(t.user_rank, 'chat_rank')}${chatLogName(t)}</div>
					<div class="cdate sub_chat">${chatLogDate(t)}</div>
					<div class="cclear logs_menu sub_chat" data-id="${t.log_id}" data-user="${t.user_id}"><i class="fa fa-ellipsis-h"></i></div>
				</div>
				${chatMemberMeta(t)}
				<div class="log_content">
					${quoted}
					<div class="chat_message tpad3">
						<div class="chat_tmessage ${textColor(t)}" style="${t.chatshop_text_css || ''}">${chatLogContent(t)}</div>
					</div>
				</div>
			</div>
		</li>
	`;
}
duoLogTemplate = (t) => {
	const quoted = renderQuote(t, true);
	return 	`
		<li id="log${t.log_id}" data="${t.log_id}" data-user="${t.user_id}" class="chat_log ch_logs ch_dlogs ${t.log_type} ${ghostLog(t.gpost)}">
			<div class="avtrig avs_menu chat_avatar" data-i="l${t.log_id}" data-av="${myAvatar(t.user_tumb)}" data-cover="${t.user_cover}" data-id="${t.user_id}" data-name="${t.user_name}" data-rank="${t.user_rank}" data-level="${t.user_level}" data-bot="${t.user_bot}" data-gender="${t.user_gender}" data-country="${t.user_country}" data-age="${t.user_age}">
				<img class="cavatar avav ${t.gborder}" src="${myAvatar(t.user_tumb)}"/>${t.chatshop_avatar_frame_html || ''}${t.chatshop_level_badge_html || ''}
			</div>
			<div class="my_text">
				<div class="btable">
					<div class="cname">${chatRank(t.user_rank, 'chat_rank')}${chatLogName(t)}</div>
					<div class="cdate sub_chat">${chatLogDate(t)}</div>
					<div class="cclear logs_menu sub_chat" data-id="${t.log_id}" data-user="${t.user_id}"><i class="fa fa-ellipsis-h"></i></div>
				</div>
				${chatMemberMeta(t)}
				<div class="log_content">
					${quoted}
					<div class="chat_message tpad3">
						<div class="chat_tmessage ${textColor(t)}" style="${t.chatshop_text_css || ''}">${chatLogContent(t)}</div>
					</div>
				</div>
			</div>
		</li>
	`;
}
systemLogTemplate = t => {
	return 	`
		<li id="log${t.log_id}" class="chat_log sys_log ${t.log_type}">
			<div data="${t.user_id}" class="get_info chat_savatar">
				<img class="savatar avav" src="${myAvatar(t.user_tumb)}"/>
			</div>
			<div class="bcell_mid chat_system hpad5">
				${t.log_type === 'system__join' ? '<span class="modern-join-log-icon" aria-hidden="true"><i class="fa fa-sign-in"></i></span>' : ''}${renderSystemMessage(t)}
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
			<li class="other_logs splog topic_log">
				<div class="topic_icon">
					<img class="tpicon" src="${t.icon}"/>
				</div>
				<div class="topic_text">
					<div class="btable">
						<div class="bcell_mid bold tptitle">
							${t.title}
						</div>
						<div onclick="hideThisPost(this)"; class="tpclear">
							<i class="fa fa-times"></i>
						</div>
					</div>
					<div class="topic_message text_small tptext">
						${t.content}
					</div>
				</div>
			</li>
		`;
	}
}
renderTopic = t => {
	if(t && typeof t === 'object' && 'content' in t){
		return topicTemplate(t);
	}
	return '';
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
	let qmenu = '';
	if(leftMode == 1) {
		qmenu = `
			<div title="${aText}" onclick="${aCall}" class="bhover left_menu_item">
				<div class="left_menu_icon">
					<i class="fa fa-${aIcon} leftmenui"></i>
					${optMenu ? `<div id="${optMenu}" class="head_notify side_notify bnotify"></div>` : ''}
				</div>
			</div>
		`;
		$('#left_menu_content').append(qmenu);
	}
	if(leftMode == 2){
		qmenu = `
			<div class="fmenu_item bhover lmenu_item" onclick="${aCall}">
				<div class="fmenu_icon">
					<i class="fa fa-${aIcon} menui"></i>
				</div>
				<div class="fmenu_text">
					${aText}
				</div>
				${optMenu ? `<div class="fmenu_notify"><div id="'${optMenu}" class="fnotify bnotify"></div></div>` : ''}
			</div>
		`;
		$('#left_main_content').append(qmenu);
	}
}

var regSpinner = `<i class="fa fa-circle-notch fa-spin fa-fw bspin reg_spinner"></i>`;
var menuSpinner = `<div class="menu_spinner_wrap"><i class="fa fa-circle-notch fa-spin fa-fw bspin menu_spinner"></i></div>`;
var largeSpinner = `<div class="large_spinner"><i class="fa fa-circle-notch fa-spin fa-fw bspin boom_spinner"></i></div>`;