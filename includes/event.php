<?php 
$current_view = "event";
define('BASE', '../');
include_once(BASE.'functions/init.inc.php'); 
require_once(BASE.'functions/date_functions.php');
require_once(BASE.'functions/template.php');

# information for the popup is sent via $_POST by a javascript snippet in 
# in function openevent() from functions/date_functions.php
# character encoding has been problematic with popups.
$event			= unserialize(stripslashes($_POST['event_data']));
$organizer 		= unserialize($event['organizer']);
$attendee 		= unserialize($event['attendee']);
$uid    		= stripslashes($_POST['uid']);

// Format event date and time
$start_date = localizeDate('%A', $event['start_unixtime']) . ', ' . date('d.m.y', $event['start_unixtime']);
$end_date   = localizeDate('%A', ($event['end_unixtime'] - 60)) . ', ' . date('d.m.y', ($event['end_unixtime'] - 60));

$event_date = $start_date;
if ($start_date != $end_date) $event_date = "$start_date - $end_date";

// All day
if ($_POST['time'] == -1) {
	$event_time = $lang['l_all_day'];
} else {
	$start_time = date($timeFormat, $event['start_unixtime']);
	$end_time   = date($timeFormat, $event['end_unixtime']);
	$event_time = $start_time;
	if ($start_time != $end_time) $event_time = "$start_time - $end_time";
}

// Duration
if ($_POST['time'] == -1) {
	$days = (int)floor((($event['end_unixtime'] - 60) - $event['start_unixtime']) / 86400) + 1;
	$days_label = ($days == 1) ? $lang['l_day'] : (isset($lang['l_days']) ? $lang['l_days'] : $lang['l_day'].'s');
	$event_duration = "$days $days_label";
} else {
	$diff = $event['end_unixtime'] - $event['start_unixtime'];
	$hours = floor($diff / 3600);
	$mins = floor(($diff % 3600) / 60);
	$event_duration = sprintf('%02d:%02d', $hours, $mins);
}
$event_time .= " ($event_duration)";

$event['event_text_raw'] = sanitizeForWeb(urldecode($event['event_text']));
$event['event_text']      = linkify_urls($event['event_text_raw']);
$event['description'] = linkify_urls(sanitizeForWeb(urldecode($event['description'])));
$event['location']    = linkify_urls(sanitizeForWeb(urldecode($event['location'])));
if (isset($event['description'])) {
	$event['description'] = preg_replace("/(blocked)?(mailto:)?([a-zA-Z0-9_.%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,4})/", '<a href="mailto:\3">\3</a>', $event['description']);
}

if (isset($organizer) && is_array($organizer)) {
	$i=0;
	$organizers = array();
	foreach ($organizer as $val) {
		if (!empty($organizer[$i]["email"])) {
			$organizers[] .= "<a href=\"mailto:{$organizer[$i]["email"]}\">" . linkify_urls($organizer[$i]["name"]) . "</a>";
		} else {
			$organizers[] .= linkify_urls($organizer[$i]["name"]);
		}
		$i++;
	}
	$organizer = implode(', ',$organizers);
}
if (isset($attendee) && is_array($attendee)) {
	$i=0;
	$attendees = array();
	foreach ($attendee as $val) {
		if (!empty($attendee[$i]["email"])) {
			$attendees[] .= "<a href=\"mailto:{$attendee[$i]["email"]}\">" . linkify_urls($attendee[$i]["name"]) . "</a>";
		} else {
			$attendees[] .= linkify_urls($attendee[$i]["name"]);
		}
		$i++;
	}
	$attendee = implode(', ',$attendees);
}
if (isset($event['location'])) $event['location'] = stripslashes($event['location']);
if (empty($attendee)) $attendee = '';
if (empty($organizer)) $organizer = '';
if ($event['url'] != '') $event['url'] = '<a href="'.$event['url'].'" target="_blank">'.$event['url'].'</a>';

switch ($event['status']){
	case 'CONFIRMED':
		$event['status'] =	$lang['l_status_confirmed'] ; 
		break;
	case 'CANCELLED':
		$event['status'] =	$lang['l_status_cancelled'] ; 
		break;
	case 'TENTATIVE':
		$event['status'] =	$lang['l_status_tentative'] ; 
		break;
	default:	
		$event['status'] =	'' ; 
}

$event_download = '';
if($phpiCal_config->event_download == 'yes') $event_download = "
<form action='' method='post'>
<input type=hidden name='event_data' value = '".$_POST['event_data']."' />
<input type=hidden name='uid' value = '".$_POST['uid']."' />
<input type='submit' name='submit' value='".$lang['l_download_event']."' />
<form>";

if (isset($_POST['submit'])){
header("Content-Type: text/calendar; charset=utf-8; name=$uid");
header("Content-Disposition: attachment; filename=$uid");
echo 
"BEGIN:VCALENDAR
VERSION:2.0
X-WR-CALNAME:".$event['calname']."
BEGIN:VEVENT
UID:$uid
SUMMARY:".$event['event_text_raw']."
CATEGORIES:".$event['calname']."
DTSTART;TZID=".$event['timezone'].":".date("Ymd\THis",$event['start_unixtime'])."
DTEND;TZID=".$event['timezone'].":".date("Ymd\THis",$event['start_unixtime'])."
CLASS:".$event['class']."
".$event['other']."
SEQUENCE:1
CREATED:20081128T075152
END:VEVENT
END:VCALENDAR
";exit;
}
$page = new Page(BASE.'templates/'.$phpiCal_config->template.'/event.tpl');

$page->replace_tags(array(
	'charset'			=> $phpiCal_config->charset,
	'cal' 				=> $event['calname'],
	'event_text' 		=> $event['event_text'],
	'event_date' 		=> $event_date,
	'event_time' 		=> $event_time,
	'description' 		=> $event['description'],
	'organizer' 		=> $organizer,
	'attendee'	 		=> $attendee,
	'status'	 		=> $event['status'],
	'location' 			=> $event['location'],
	'event_download'	=> $event_download,
	'url'      			=> $event['url'],
	'cal_title_full'	=> $event['calname'],
	'template'			=> $phpiCal_config->template,
	'l_date' 			=> $lang['l_date'],
	'l_time' 			=> $lang['l_time'],
	'l_summary' 		=> $lang['l_summary'],
	'l_description'		=> $lang['l_description'],
	'l_organizer'		=> $lang['l_organizer'],
	'l_attendee'		=> $lang['l_attendee'],
	'l_status'			=> $lang['l_status'],
	'l_location'		=> $lang['l_location'],
	'l_url'     		=> $lang['l_url']
		
	));

$page->output();

?>
