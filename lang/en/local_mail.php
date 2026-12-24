<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/*
 * SPDX-FileCopyrightText: 2012-2014 Institut Obert de Catalunya <https://ioc.gencat.cat>
 * SPDX-FileCopyrightText: 2014-2017 Marc Català <reskit@gmail.com>
 * SPDX-FileCopyrightText: 2016-2025 Albert Gasset <albertgasset@fsfe.org>
 * SPDX-FileCopyrightText: 2023-2024 Proyecto UNIMOODLE <direccion.area.estrategia.digital@uva.es>
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/**
 * English language strings.
 *
 * @package    local_mail
 * @copyright  2012-2025 Institut Obert de Catalunya, Marc Català, Albert Gasset, Proyecto UNIMOODLE
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['addrecipients'] = 'Add recipients';
$string['all'] = 'All';
$string['allcourses'] = 'All courses';
$string['allgroups'] = 'All groups';
$string['allroles'] = 'All roles';
$string['allusers'] = 'All users';
$string['apply'] = 'Apply';
$string['bcc'] = 'Bcc';
$string['cachedef_courses'] = 'Course information';
$string['cachedef_labels'] = 'Label information';
$string['cancel'] = 'Cancel';
$string['cannotsendmailtouser'] = 'You cannot send mail to this user in this course';
$string['cc'] = 'Cc';
$string['changecourse'] = 'Change course';
$string['clearsearch'] = 'Clear search';
$string['close'] = 'Close';
$string['color'] = 'Color';
$string['colorblue'] = 'Blue';
$string['colorcyan'] = 'Cyan';
$string['colorgray'] = 'Gray';
$string['colorgreen'] = 'Green';
$string['colorindigo'] = 'Indigo';
$string['colororange'] = 'Orange';
$string['colorpink'] = 'Pink';
$string['colorpurple'] = 'Purple';
$string['colorred'] = 'Red';
$string['colorteal'] = 'Teal';
$string['coloryellow'] = 'Yellow';
$string['compose'] = 'Compose';
$string['configautosaveinterval'] = 'Autosave interval';
$string['configautosaveintervaldesc'] = 'Interval in seconds between automatic draft saves.';
$string['configcoursebadges'] = 'Course badges';
$string['configcoursebadgesdesc'] = 'Sets the type of course name displayed in messages.';
$string['configcoursebadgeslength'] = 'Length of course badges';
$string['configcoursebadgeslengthdesc'] = 'Limit the length of course badges to this approximate number of characters.';
$string['configcourselink'] = 'Course link';
$string['configcourselinkdesc'] = 'Displays a link to the current course at the top of the page.';
$string['configcoursetrays'] = 'Course trays';
$string['configcoursetraysdesc'] = 'Sets which courses are displayed in menus.';
$string['configcoursetraysname'] = 'Name of course trays';
$string['configcoursetraysnamedesc'] = 'Sets the type of course name displayed in menus.';
$string['configenablebackup'] = 'Backup / restore';
$string['configenablebackupdesc'] = 'Enable backup and restore of mail messages and labels.';
$string['configentrypoints'] = 'Send mail from course pages';
$string['configentrypointsdesc'] = 'Where a "Send mail" link opens a short message form. Only inside a course: the global profile and the site course never show one, and only users the sender may mail in that course are offered.';
$string['configfilterbycourse'] = 'Filter by course';
$string['configfilterbycoursedesc'] = 'Sets the type of course name used in the filter by course.';
$string['configglobaltrays'] = 'Global trays';
$string['configglobaltraysdesc'] = 'Sets which global trays are displayed in menus. Inbox is always visible.';
$string['configincrementalsearch'] = 'Instant search';
$string['configincrementalsearchdesc'] = 'Enables displaying results while the user is typing in the search box.';
$string['configincrementalsearchlimit'] = 'Instant search limit';
$string['configincrementalsearchlimitdesc'] = 'Sets the maximum number of recent messages included in instant search. Increasing this number can have a negative impact on database performance.';
$string['configmaxattachments'] = 'Number of attachments';
$string['configmaxattachmentsdesc'] = 'Sets the maximum number of attachments allowed per message.';
$string['configmaxattachmentsize'] = 'Attachment size';
$string['configmaxattachmentsizedesc'] = 'Sets the maximum size of attachments allowed per message.';
$string['configmaxrecipients'] = 'Number of recipients';
$string['configmaxrecipientsdesc'] = 'Sets the maximum number of recipients allowed per message.';
$string['configretentionenabled'] = 'Retention policy';
$string['configretentionenableddesc'] = 'Enables the automatic removal of old mail described by the settings below. While this is off, none of them has any effect and nothing is ever removed automatically.';
$string['configretentionpurge'] = 'Delete messages nobody can see any more';
$string['configretentionpurgedesc'] = 'Deletes a message, its attachments and everything recorded about it once every single participant has removed it, whether through the settings above or by emptying their own trash. This is the only part of the policy that cannot be undone, and the only one that frees storage. Switching it on for the first time on an established site can remove a great deal at once, since it also reaches messages everyone deleted by hand years ago; run "php local/mail/cli/retention.php --dry-run" first to see how much.';
$string['configretentiontrashdays'] = 'Days before other mail is removed from the trash';
$string['configretentiontrashdaysdesc'] = 'Sets how long any mail other than updates stays in the trash before being removed for good, including messages people wrote to each other. Set to 0 to keep it indefinitely, which is the default.';
$string['configretentionupdatesdays'] = 'Days before updates are moved to the trash';
$string['configretentionupdatesdaysdesc'] = 'Sets how old a message in Updates has to be before it is moved to the trash, counted from the day it arrived. Messages the user starred, labelled, replied to or took back out of the trash are left alone. Set to 0 to never move them.';
$string['configretentionupdatestrashdays'] = 'Days before updates are removed from the trash';
$string['configretentionupdatestrashdaysdesc'] = 'Sets how long a message in Updates stays in the trash before being removed for good, counted from the day it was moved there. Set to 0 to keep it indefinitely.';
$string['configusersearchlimit'] = 'User search limit';
$string['configusersearchlimitdesc'] = 'Sets the maximum number of results displayed in the user search.';
$string['course'] = 'Course';
$string['coursereadonly'] = 'Mail in this course is read only: you can read and organise its messages, but not write, reply or forward.';
$string['courseswithunreadmessages'] = 'Courses with unread messages';
$string['create'] = 'Create';
$string['date'] = 'Date';
$string['deletedmessagecontent'] = 'The content of this message has been deleted and is no longer available.';
$string['deletedmessagesubject'] = 'Deleted message';
$string['deleteduser'] = 'Deleted user';
$string['deleteforever'] = 'Delete forever';
$string['deleteforevermessageconfirm'] = 'Are you sure you want to permanently delete this message?';
$string['deleteforeverselectedconfirm'] = 'Are you sure you want to permanently delete the selected messages?';
$string['deletelabel'] = 'Delete label';
$string['deletelabelconfirm'] = 'Are you sure you want to permanently delete the label \'{$a}\'?';
$string['downloadall'] = 'Download all';
$string['draft'] = 'Draft';
$string['drafts'] = 'Drafts';
$string['draftsaved'] = 'Draft saved';
$string['editlabel'] = 'Edit label';
$string['emptytrash'] = 'Empty trash';
$string['emptytrashconfirm'] = 'Are you sure you want to permanently delete all messages in the trash?';
$string['entrypointparticipants'] = 'Participants page: "With selected users..." menu';
$string['entrypointprofileheader'] = 'Course profile: button beside the user\'s name';
$string['entrypointprofilenode'] = 'Course profile: link in the user details';
$string['entrypoints'] = 'Entry points';
$string['error'] = 'Error';
$string['errorcoursenotfound'] = 'Course with ID {$a} not found';
$string['errordraftgone'] = 'This draft was sent or deleted in another session. Your latest changes were not saved.';
$string['erroremptylabelname'] = 'The name of the label is empty';
$string['erroremptyrecipients'] = 'The message has no recipient';
$string['erroremptysubject'] = 'The subject of the message is empty';
$string['errorgroupnotfound'] = 'Group with ID {$a} not found';
$string['errorinvalidrecipients'] = 'You cannot send mail to some of the recipients';
$string['errorlabelnotfound'] = 'Label with ID {$a} not found';
$string['errormessagenotfound'] = 'Message with {$a} not found';
$string['errornocourses'] = 'You do not have permission to send or receive mail in any course';
$string['errornogroups'] = 'You are not a member of any group in this course';
$string['errorpluginnotinstalled'] = 'Mail plugin is not correctly installed or upgraded';
$string['errorrepeatedlabelname'] = 'A label with this name already exists';
$string['errortoomanyrecipients'] = 'The message exceeds the allowed limit of {$a} recipients';
$string['errorusernotfound'] = 'User with ID {$a} not found';
$string['eventdraftcreated'] = 'Draft created';
$string['eventdraftdeleted'] = 'Draft deleted';
$string['eventdraftupdated'] = 'Draft updated';
$string['eventdraftviewed'] = 'Draft viewed';
$string['eventlabelcreated'] = 'Label created';
$string['eventlabeldeleted'] = 'Label deleted';
$string['eventlabelupdated'] = 'Label updated';
$string['eventmessagedeleted'] = 'Message moved to the trash';
$string['eventmessagedeletedforever'] = 'Message deleted forever';
$string['eventmessagelabelsupdated'] = 'Message labels updated';
$string['eventmessagerestored'] = 'Message restored from the trash';
$string['eventmessagesent'] = 'Message sent';
$string['eventmessageviewed'] = 'Message viewed';
$string['eventretentionapplied'] = 'Mail retention policy applied';
$string['eventtrashemptied'] = 'Trash emptied';
$string['forward'] = 'Forward';
$string['forwardedmessage'] = 'Forwarded message';
$string['from'] = 'From';
$string['gotocourse'] = 'Go to course {$a}';
$string['hasattachments'] = 'Has attachments';
$string['help'] = 'Help';
$string['inbox'] = 'Inbox';
$string['labels'] = 'Labels';
$string['locked'] = 'Locked';
$string['mail:mailsamerole'] = 'Send mail to users with the same role';
$string['mail:usemail'] = 'Use mail';
$string['mail:viewmail'] = 'Read mail without writing';
$string['markasread'] = 'Mark as read';
$string['markasstarred'] = 'Mark as starred';
$string['markasunread'] = 'Mark as unread';
$string['markasunstarred'] = 'Mark as not starred';
$string['markmessagesasread'] = 'Mark messages as read';
$string['messagelist'] = 'Message list';
$string['messagemovedtotrash'] = 'A message has been moved to trash';
$string['messageprovider:mail'] = 'Mail received notification';
$string['messagerestored'] = 'A message has been restored';
$string['messages'] = 'Messages';
$string['messagesent'] = 'Message sent';
$string['messagesmovedtotrash'] = '{$a} messages have been moved to trash';
$string['messagesperpage'] = 'Messages per page';
$string['messagesrestored'] = '{$a} messages have been restored';
$string['more'] = 'More';
$string['movetotrash'] = 'Move to trash';
$string['mtubecontactteam'] = 'Contact the course team';
$string['mtubesendmailto'] = 'Send mail to {$a}';
$string['name'] = 'Name';
$string['navigation'] = 'Navigation';
$string['newlabel'] = 'New label';
$string['newmail'] = 'New mail';
$string['nextmessage'] = 'Next message';
$string['nextpage'] = 'Next page';
$string['nocoursematchestext'] = 'No course matches the entered text';
$string['nomessagesfound'] = 'No messages found';
$string['none'] = 'None';
$string['norecipient'] = '(no recipient)';
$string['nosubject'] = '(no subject)';
$string['notifications'] = 'Notifications';
$string['notificationsmallmessage'] = '{$a->user} has sent you a message in course {$a->course}';
$string['notificationsubject'] = 'New mail in {$a}';
$string['nousersfound'] = 'No users found';
$string['pagingrange'] = '{$a->first}-{$a->last}';
$string['pagingrangetotal'] = '{$a->first}-{$a->last} of {$a->total}';
$string['pagingsingle'] = '{$a->index} of {$a->total}';
$string['pluginname'] = 'Mail';
$string['preferences'] = 'Preferences';
$string['previousmessage'] = 'Previous message';
$string['previouspage'] = 'Previous page';
$string['privacy:metadata:core_files'] = 'Message attachments.';
$string['privacy:metadata:local_mail_labels'] = 'User-created labels.';
$string['privacy:metadata:local_mail_labels:color'] = 'The color of the label.';
$string['privacy:metadata:local_mail_labels:name'] = 'The name of the label.';
$string['privacy:metadata:local_mail_labels:userid'] = 'The ID of the user of the label.';
$string['privacy:metadata:local_mail_message_labels'] = 'Relation of messages and labels.';
$string['privacy:metadata:local_mail_message_labels:courseid'] = 'The ID of the course of the message.';
$string['privacy:metadata:local_mail_message_labels:deleted'] = 'The deleted status of the message for the user of the label (0: not deleted, 1: deleted).';
$string['privacy:metadata:local_mail_message_labels:draft'] = 'The draft status of the message (0: sent, 1: draft).';
$string['privacy:metadata:local_mail_message_labels:labelid'] = 'The ID of the label.';
$string['privacy:metadata:local_mail_message_labels:messageid'] = 'The ID of the message.';
$string['privacy:metadata:local_mail_message_labels:role'] = 'The role of the user of the label in the message (1: from, 2: to, 3: cc, 4: bcc).';
$string['privacy:metadata:local_mail_message_labels:starred'] = 'The starred status of the message for the user of the label (0: not starred, 1: starred).';
$string['privacy:metadata:local_mail_message_labels:time'] = 'The timestamp when the message was sent, or last updated if it is a draft.';
$string['privacy:metadata:local_mail_message_labels:unread'] = 'The unread status of the message for the user of the label (0: read, 1: unread).';
$string['privacy:metadata:local_mail_message_refs'] = 'Message references.';
$string['privacy:metadata:local_mail_message_refs:messageid'] = 'The ID of the message.';
$string['privacy:metadata:local_mail_message_refs:reference'] = 'The ID of the referenced message.';
$string['privacy:metadata:local_mail_message_users'] = 'Relation of messages and users.';
$string['privacy:metadata:local_mail_message_users:category'] = 'The category of the message (0: primary, 1: updates).';
$string['privacy:metadata:local_mail_message_users:courseid'] = 'The ID of the course of the message.';
$string['privacy:metadata:local_mail_message_users:deleted'] = 'The deleted status of the message for the user (0: not deleted, 1: deleted, 2: deleted forever).';
$string['privacy:metadata:local_mail_message_users:draft'] = 'The draft status of the message (0: sent, 1: draft).';
$string['privacy:metadata:local_mail_message_users:messageid'] = 'The ID of the message.';
$string['privacy:metadata:local_mail_message_users:role'] = 'The role of the user in the message (1: from, 2: to, 3: cc, 4: bcc).';
$string['privacy:metadata:local_mail_message_users:starred'] = 'The starred status of the message for the user (0: not starred, 1: starred).';
$string['privacy:metadata:local_mail_message_users:time'] = 'The timestamp when the message was sent, or last updated if it is a draft.';
$string['privacy:metadata:local_mail_message_users:timedeleted'] = 'The timestamp when the user moved the message to the trash, or 0 if it is not in the trash. For a generated message that the user took back out of the trash, the timestamp when they did.';
$string['privacy:metadata:local_mail_message_users:unread'] = 'The unread status of the message for the user (0: read, 1: unread).';
$string['privacy:metadata:local_mail_message_users:userid'] = 'The ID of the user.';
$string['privacy:metadata:local_mail_messages'] = 'Sent messages and drafts.';
$string['privacy:metadata:local_mail_messages:attachments'] = 'The number of attachments in the message.';
$string['privacy:metadata:local_mail_messages:component'] = 'The component that originated the message, or empty if a person composed it.';
$string['privacy:metadata:local_mail_messages:content'] = 'The content of the message.';
$string['privacy:metadata:local_mail_messages:courseid'] = 'The ID of the course of the message.';
$string['privacy:metadata:local_mail_messages:draft'] = 'The draft status of the message (0: sent, 1: draft).';
$string['privacy:metadata:local_mail_messages:format'] = 'The format of the content of the message.';
$string['privacy:metadata:local_mail_messages:normalizedcontent'] = 'The normalized content of the message for searching.';
$string['privacy:metadata:local_mail_messages:normalizedsubject'] = 'The normalized subject of the message for searching.';
$string['privacy:metadata:local_mail_messages:subject'] = 'The subject of the message.';
$string['privacy:metadata:local_mail_messages:time'] = 'The timestamp when the message was sent, or last updated if it is a draft.';
$string['privacy:metadata:preference:local_mail_mailsperpage'] = 'The number of displayed messages per page.';
$string['privacy:metadata:preference:local_mail_markasread'] = 'Mark received messages as read when the notification is sent (0: no, 1: yes).';
$string['quickcomposeopenfull'] = 'Open in the full editor (attachments, Cc)';
$string['quickcomposerecipientcount'] = '{$a} recipients';
$string['quickcomposesendas'] = 'Send as';
$string['quickcomposeunreachable'] = '{$a} that you cannot mail';
$string['read'] = 'Read';
$string['references'] = 'References';
$string['remove'] = 'Remove';
$string['reply'] = 'Reply';
$string['replyall'] = 'Reply all';
$string['restore'] = 'Restore';
$string['restoremessageconfirm'] = 'Are you sure you want to restore the selected messages?';
$string['retention'] = 'Retention';
$string['retentionnoticetrash'] = 'Messages moved to the trash more than {$a} days ago are removed automatically.';
$string['retentionnoticetrashupdates'] = 'Updates moved to the trash more than {$a} days ago are removed automatically.';
$string['retentionnoticeupdates'] = 'Updates older than {$a} days are moved to the trash automatically. Messages you starred, labelled, replied to or took back out of the trash are kept.';
$string['save'] = 'Save';
$string['search'] = 'Search';
$string['searchallmessages'] = 'Search all messages';
$string['searchdate'] = 'Date';
$string['searchdatehelp'] = 'Search messages with this date or an earlier date.';
$string['searchfrom'] = 'From';
$string['searchhasattachments'] = 'Has attachments';
$string['searchoptions'] = 'Search options';
$string['searchto'] = 'To';
$string['searchunreadonly'] = 'Unread only';
$string['select'] = 'Select';
$string['send'] = 'Send';
$string['sendmail'] = 'Send mail';
$string['sentplural'] = 'Sent';
$string['showrecentmessages'] = 'Show recent messages';
$string['starred'] = 'Starred';
$string['starredplural'] = 'Starred';
$string['subject'] = 'Subject';
$string['task_apply_retention'] = 'Apply the mail retention policy';
$string['to'] = 'To';
$string['toomanyusersfound'] = 'Found more users than can be displayed. Enter some text or select a role or group to narrow the search.';
$string['trash'] = 'Trash';
$string['trays'] = 'Trays';
$string['unavailablerecipient'] = 'Recipient you cannot mail';
$string['undo'] = 'Undo';
$string['unread'] = 'Unread';
$string['unstarred'] = 'Not starred';
$string['updates'] = 'Updates';
$string['viewmessage'] = 'View message';
