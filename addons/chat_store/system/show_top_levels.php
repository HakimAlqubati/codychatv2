<?php
$load_addons = 'chat_store';
require_once('../../../system/config_addons.php');

$leader_list = '';

function quizLeader($add, $rank)
{
    global $lang;
    $add_me = '';
    return '<li class="c-list__item">
    <div class="c-list__grid">
                <div class="c-flag c-place u-bg--transparent '. showRankColor($rank) .'">' . $rank . '</div>
                <div class="c-media">
                    <img class="get_info c-avatar c-media__img" src="' . myavatar($add['user_tumb']) . '" data="' . $add['user_id'] . '" />
                    <div class="c-media__content">
                        <div class="c-media__title">' . $add["user_name"] . '</div>
                        <a class="c-media__link u-text--small" target="_blank">' . showRanksIcon($rank) . '</a>
                    </div>
                </div>
                <div class="u-text--right c-kudos '. showRankColors($rank) .'">
                    <div class="u-mt--8">
                        <strong>' . $add['user_level'] . '</strong> '. showRanksEmojy($rank) .'
                    </div>
                </div>
            </div>
    </li>';
}


$get_leader = $mysqli->query("SELECT * FROM boom_users WHERE user_level > 0 AND user_bot = 0 ORDER BY user_level DESC, user_rank DESC LIMIT 50");
if ($get_leader->num_rows > 0) {
    $rank = 1;
    while ($add = $get_leader->fetch_assoc()) {
        $leader_list .= quizLeader($add, $rank);
        $rank++;
    }
} else {
    $leader_list .= emptyZone($lang['no_data']);
}
function showRanks($ran)
{
    switch ($ran) {
        case 1:
            return 'style="background:#ffe5c0;color:#800000;"';
        case 2:
            return 'style="background:#e2e2ff;color:#000080;"';
        case 3:
            return 'style="background:#e2ffe4;color:#005d06;"';
        default:
            return '';
    }
}
function showRankColor($icon)
{
    switch ($icon) {
        case 1:
            return 'u-text--dark u-bg--yellow';
        case 2:
            return 'u-text--dark u-bg--teal';
        case 3:
            return 'u-text--dark u-bg--orange';
        default:
            return '';
    }
}
function showRankColors($icon)
{
    switch ($icon) {
        case 1:
            return 'u-text--yellow';
        case 2:
            return 'u-text--teal';
        case 3:
            return 'u-text--orange';
        default:
            return 'u-text--white';
    }
}
function showRanksEmojy($icon)
{
    switch ($icon) {
        case 1:
            return '🏆';
        case 2:
            return '⭐️';
        case 3:
            return '💯';
        default:
            return '🔥';
    }
}
function showRanksIcon($icon)
{
    switch ($icon) {
        case 1:
            return 'Chat King';
        case 2:
            return 'Member of royal family';
        case 3:
            return 'One of the chat princes';
        default:
            return 'Classy';
    }
}
?>
<style>.modal_top{background:white;}.close_modal{color:black;}</style>
<style>:root{--black:#000000;--white:#ffffff;--darkest:#101010;--darker:#16171A;--dark:#A3AFBF;--medium:#DFE7EF;--light:#CAD4E1;--lighter:#F5F8FC;--lightest:var(--white);--primary:#7B16FF;--primary-light:#DDD9FF;--primary-trans:rgba(123,22,255,0.4);--yellow:#FDCB6E;--orange:#E17055;--teal:#00CEC9;--bg:var(--darkest);--color:var(--lightest);--surface:var(--darker)}html{font-size:62.5%;box-sizing:border-box}*,:after,:before{box-sizing:inherit}body,html{width:100%;height:100%}body{background:var(--bg);color:var(--color);font-size:1.6rem;font-family:'Overpass Mono',system-ui}h1,h2,h3,h4,h5,h6{font-weight:400;text-transform:uppercase;letter-spacing:.05em;margin-top:.8rem;margin-bottom:.8rem;font-family:'Overpass Mono',system-ui;}a{color:#bf8fff;text-decoration:none;-webkit-transition:all 120ms ease-out 0s;transition:all 120ms ease-out 0s;display:inline-block;border-radius:.4rem}a:hover{background:var(--primary-trans);color:var(--primary-light);box-shadow:0 0 0 .4rem var(--primary-trans)}button,input,select,textarea{font-family:inherit;color:inherit}button:active,button:focus,input:active,input:focus,select:active,select:focus,textarea:active,textarea:focus{outline:0}button,select{cursor:pointer}.l-wrapper{width:100%;max-width:960px;margin:auto;padding:1.6rem 1.6rem 1.6rem}.l-grid{display:block;grid-template-columns:1fr 2fr;grid-column-gap:1.6rem;grid-row-gap:1.6rem;position:relative}@media screen and (max-width:700px){.l-grid{grid-template-columns:1fr}}.c-header{padding:1.6rem 0;display:-webkit-box;display:flex;-webkit-box-pack:justify;justify-content:space-between;-webkit-box-align:center;align-items:center;margin-bottom:2.4rem;position:relative}.c-header:before{content:'';position:absolute;bottom:0;right:0;left:0;height:.2rem;background:var(--primary-trans)}.c-card{border-radius:.8rem;background:var(--surface);width:100%;margin-bottom:1.6rem;box-shadow:0 0 0 1px rgba(255,255,255,.12)}.c-card__body,.c-card__header{padding:2.4rem}@media screen and (max-width:700px){.c-card__body,.c-card__header{padding:1.2rem}}.c-card__header{display:-webkit-box;display:flex;-webkit-box-align:center;align-items:center;-webkit-box-pack:justify;justify-content:space-between;padding-bottom:0}@media screen and (max-width:700px){.c-card__header{-webkit-box-orient:vertical;-webkit-box-direction:normal;flex-direction:column}}@media screen and (max-width:700px){.c-place{-webkit-transform:translateY(4px);transform:translateY(4px)}}.c-logo{display:inline-block;width:100%;max-width:17.6rem;-webkit-user-select:none;-moz-user-select:none;-ms-user-select:none;user-select:none}.c-list{margin:0;padding:0;list-style-type:none}.c-list__item{padding:1.6rem 0}.c-list__item .c-flag{margin-top:.8rem}@media screen and (max-width:700px){.c-list__item .c-flag{margin-top:.4rem}}.c-list__grid{display:grid;grid-template-columns:4.8rem 3fr 1fr;grid-column-gap:2.4rem}@media screen and (max-width:700px){.c-list__grid{grid-template-columns:3.2rem 3fr 1fr;grid-column-gap:.8rem}}.c-media{display:-webkit-inline-box;display:inline-flex;-webkit-box-align:center;align-items:center}.c-media__content{padding-right:1.6rem}@media screen and (max-width:700px){.c-media__content{padding-right:.8rem}}.c-media__title{margin-bottom:.4rem;color:white;}@media screen and (max-width:700px){.c-media__title{font-size:1.4rem}}.c-avatar{display:-webkit-inline-box;display:inline-flex;-webkit-box-align:center;align-items:center;-webkit-box-pack:center;justify-content:center;width:4.8rem;height:4.8rem;box-shadow:inset 0 0 0 1px currentColor;border-radius:50%;background:var(--lightest);color:var(--dark)}@media screen and (max-width:700px){.c-avatar{width:3.2rem;height:3.2rem}}.c-avatar--lg{width:9.6rem;height:9.6rem}.c-button{display:inline-block;background:var(--dark);border:0;border-radius:.4rem;padding:1.2rem 2rem;-webkit-transition:all 120ms ease-out 0s;transition:all 120ms ease-out 0s}.c-button--block{display:block;width:100%}.c-button:focus,.c-button:hover{-webkit-filter:brightness(.9);filter:brightness(.9)}.c-button:focus{box-shadow:0 0 0 .4rem var(--primary-trans)}.c-button:active{box-shadow:0 0 0 .4rem var(--primary-trans),inset 0 0 .8rem rgba(0,0,0,.2);-webkit-filter:brightness(.8);filter:brightness(.8)}.c-select{background:0 0;padding:1.2rem;-webkit-appearance:none;-moz-appearance:none;appearance:none;font-size:1.4rem;border-color:rgba(255,255,255,.2);-webkit-transition:all 120ms ease-out 0s;transition:all 120ms ease-out 0s}.c-select:hover{background:var(--darkest)}.c-flag{display:-webkit-inline-box;display:inline-flex;-webkit-box-align:center;align-items:center;-webkit-box-pack:center;justify-content:center;width:3.2rem;height:3.2rem;background:var(--lightest);color:var(--dark);border-radius:.4rem}@media screen and (max-width:700px){.c-flag{width:2.4rem;height:2.4rem}}.c-button--light{background:var(--lightest)}.c-button--primary{background:var(--primary)}.c-button--dark{background:var(--darkest)}.c-button--transparent{background:0 0}.c-button--medium{background:var(--medium)}.c-button--yellow{background:var(--yellow)}.c-button--orange{background:var(--orange)}.c-button--teal{background:var(--teal)}.c-button--light-gradient{background:-webkit-gradient(linear,left bottom,left top,from(var(--light)),to(var(--lightest)));background:linear-gradient(to top,var(--light),var(--lightest))}.u-text--title{font-family:Oswald,system-ui}.u-text--left{text-align:right}.u-text--center{text-align:center}.u-text--right{text-align:left}.u-bg--light{background:var(--lightest)!important}.u-text--light{color:var(--lightest)!important}.u-bg--primary{background:var(--primary)!important}.u-text--primary{color:var(--primary)!important}.u-bg--dark{background:var(--darkest)!important}.u-text--dark{color:var(--darkest)!important}.u-bg--transparent{background:0 0!important}.u-text--transparent{color:transparent!important}.u-bg--medium{background:var(--medium)!important}.u-text--medium{color:var(--medium)!important}.u-bg--yellow{background:var(--yellow)!important}.u-text--yellow{color:var(--yellow)!important}.u-bg--orange{background:var(--orange)!important}.u-text--orange{color:var(--orange)!important}.u-bg--teal{background:var(--teal)!important}.u-text--teal{color:var(--teal)!important}.u-bg--light-gradient{background:-webkit-gradient(linear,left bottom,left top,from(var(--light)),to(var(--lightest)))!important;background:linear-gradient(to top,var(--light),var(--lightest))!important}.u-text--light-gradient{color:linear-gradient(to top,var(--light),var(--lightest))!important}.u-display--flex{display:-webkit-box;display:flex}.u-align--center{-webkit-box-align:center;align-items:center}.u-justify--center{-webkit-box-pack:center;justify-content:center}.u-align--flex-end{-webkit-box-align:end;align-items:flex-end}.u-justify--flex-end{-webkit-box-pack:end;justify-content:flex-end}.u-align--flex-start{-webkit-box-align:start;align-items:flex-start}.u-justify--flex-start{-webkit-box-pack:start;justify-content:flex-start}.u-align--space-between{-webkit-box-align:space-between;align-items:space-between}.u-justify--space-between{-webkit-box-pack:justify;justify-content:space-between}.u-text--small{font-size:1.4rem}.u-pl--2{padding-right:.2rem}.u-ml--2{margin-left:.2rem}.u-pr--2{padding-right:.2rem}.u-mr--2{margin-right:.2rem}.u-pb--2{padding-bottom:.2rem}.u-mb--2{margin-bottom:.2rem}.u-pt--2{padding-top:.2rem}.u-mt--2{margin-top:.2rem}.u-pl--4{padding-right:.4rem}.u-ml--4{margin-left:.4rem}.u-pr--4{padding-right:.4rem}.u-mr--4{margin-right:.4rem}.u-pb--4{padding-bottom:.4rem}.u-mb--4{margin-bottom:.4rem}.u-pt--4{padding-top:.4rem}.u-mt--4{margin-top:.4rem}.u-pl--8{padding-right:.8rem}.u-ml--8{margin-left:.8rem}.u-pr--8{padding-right:.8rem}.u-mr--8{margin-right:.8rem}.u-pb--8{padding-bottom:.8rem}.u-mb--8{margin-bottom:.8rem}.u-pt--8{padding-top:.8rem}.u-mt--8{margin-top:.8rem}.u-pl--16{padding-right:1.6rem}.u-ml--16{margin-left:1.6rem}.u-pr--16{padding-right:1.6rem}.u-mr--16{margin-right:1.6rem}.u-pb--16{padding-bottom:1.6rem}.u-mb--16{margin-bottom:1.6rem}.u-pt--16{padding-top:1.6rem}.u-mt--16{margin-top:1.6rem}.u-pl--24{padding-right:2.4rem}.u-ml--24{margin-left:2.4rem}.u-pr--24{padding-right:2.4rem}.u-mr--24{margin-right:2.4rem}.u-pb--24{padding-bottom:2.4rem}.u-mb--24{margin-bottom:2.4rem}.u-pt--24{padding-top:2.4rem}.u-mt--24{margin-top:2.4rem}.u-pl--32{padding-right:3.2rem}.u-ml--32{margin-left:3.2rem}.u-pr--32{padding-right:3.2rem}.u-mr--32{margin-right:3.2rem}.u-pb--32{padding-bottom:3.2rem}.u-mb--32{margin-bottom:3.2rem}.u-pt--32{padding-top:3.2rem}.u-mt--32{margin-top:3.2rem}.u-text--white{color:white;}</style>
<div class="l-wrapper">
    <div class="l-grid">
        <div class="l-grid__item">
            <div class="c-card">
            <div class="c-card__header" style="
    background: #292b2f;
    border-radius: 5px 5px 0 0;padding-bottom: 15px;
">
          <h3 style="color:white;font-family: 'Overpass Mono',system-ui !important;"> Top Level Users</h3>
          
        </div>
                
                    <ul class="c-list" id="list">
                        <?php echo $leader_list; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>