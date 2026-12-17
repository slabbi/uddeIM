<?php
// uddeIM - GNU/GPLv3, see LICENSES folder.

namespace Uddeim\Component\Uddeim\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\BaseDatabaseModel;

/**
 * Import of messages from other private message components.
 * The importers for the 15 supported components are moved unchanged from
 * the legacy uddeIMimportPMS(); only the flow around them is new.
 */
class ImportModel extends BaseDatabaseModel
{
    /** Messages per partial import, as offered on the Import page. */
    public const BATCH = 5000;

    /** @var array<int, string> query that counts the messages of each source */
    private const COUNT_SQL = [
        1  => 'SELECT count(id) FROM `#__pms`',
        2  => 'SELECT count(id) FROM `#__pms`',
        3  => 'SELECT count(id) FROM `#__jim`',
        4  => 'SELECT count(id) FROM `#__abim_data`',
        5  => 'SELECT count(*) FROM `#__jam` AS m LEFT JOIN `#__jam_receivers` AS r ON r.mid=m.id WHERE draft=0',
        6  => 'SELECT count(id) FROM `#__mypms`',
        7  => 'SELECT count(m.id) FROM `#__missus` AS m JOIN `#__missus_receipt` AS r WHERE m.id = r.id AND m.is_draft=0',
        8  => 'SELECT count(id) FROM `#__primezilla_inbox`',
        9  => 'SELECT count(id) FROM `#__pms`',
        10 => 'SELECT count(id) FROM `#__mypms`',
        11 => 'SELECT count(id) FROM `#__jim`',
        12 => 'SELECT count(id) FROM `#__pms`',
        13 => 'SELECT count(*) FROM `#__community_msg_recepient`',
        14 => 'SELECT count(n) FROM `#__messaging`',
        15 => 'SELECT count(id) FROM `#__cdpuremessenger`',
    ];

    /**
     * Components found in the database, with their number of messages.
     *
     * @return array<int, int> type => message count
     */
    public function getSources(): array
    {
        $db = $this->getDatabase();
        $sources = [];

        foreach (uddeIMcheckPMStype() as $type) {
            $type = (int) $type;
            if (isset(self::COUNT_SQL[$type])) {
                $sources[$type] = (int) $db->setQuery(self::COUNT_SQL[$type])->loadResult();
            }
        }

        return $sources;
    }

    /**
     * Import all messages of one source ($count = 0) or one batch of
     * self::BATCH messages starting at $start, then record that an import was done.
     */
    public function import(int $type, int $start, int $count, object $config): void
    {
        $database  = uddeIMgetDatabase();
        $mypmstype = $type;
        $limit     = $count > 0 ? ' LIMIT ' . $start . ',' . $count : '';

        // **************************************************************************************************
        	if ($mypmstype==1) {     // import myPMS II 2.x

        		$sql="SELECT id, whofrom, username AS whoto, date, time, message, subject, readstate FROM `#__pms`".$limit;
        		$database->setQuery($sql);
        		$allpms=$database->loadObjectList();
        		foreach($allpms as $thepms) {
        			// convert the usernames saved in the PMS messages to user IDs
        			$sql="SELECT id FROM `#__users` WHERE `username`=".$database->quote((string)$thepms->whofrom);
        			$database->setQuery($sql);
        			$fromid=$database->loadResult();

        			$sql="SELECT id FROM `#__users` WHERE `username`=".$database->quote((string)$thepms->whoto);
        			$database->setQuery($sql);
        			$toid=$database->loadResult();

        			// merge the PMS fields date and time into one single unix timestamp
        			$totaldate=$thepms->date." ".$thepms->time;
        			$unixdate=strtotime($totaldate);

        			if ($thepms->subject)
        				$pmessage="[b]".$thepms->subject."[/b]\n\n".$thepms->message;
        			else
        				$pmessage=$thepms->message;

        			$pmessage = self::fixImport($pmessage);

        			$toread=$thepms->readstate;

        			if($fromid && $toid && $pmessage) {
        				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, toread) VALUES (".(int)$fromid.", ".(int)$toid.", ".$database->quote(stripslashes($pmessage)).", ".$unixdate.", ".(int)$toread.")";
        				$database->setQuery( $sql );
        				$database->execute();
        			}
        		}

        	} elseif ($mypmstype==2) {     // import myPMS Enhanced 2.x

        		$sql="SELECT id, sender_id, recip_id, date, time, message, subject, readstate, inbox, sent_items FROM `#__pms`".$limit;
        		$database->setQuery($sql);
        		$allpms=$database->loadObjectList();
        		foreach($allpms as $thepms) {
        			$fromid=$thepms->sender_id;
        			$toid  =$thepms->recip_id;

        			// merge the PMS fields date and time into one single unix timestamp
        			$totaldate=$thepms->date." ".$thepms->time;
        			$unixdate=strtotime($totaldate);

        			if ($thepms->subject)
        				$pmessage="[b]".$thepms->subject."[/b]\n\n".$thepms->message;
        			else
        				$pmessage=$thepms->message;
        			$pmessage=str_replace("<br />", "", $pmessage);
        			$pmessage=str_replace("<br/>", "", $pmessage);
        			$pmessage=str_replace("<br>", "", $pmessage);	
        			$pmessage=stripslashes($pmessage);
        			$pmessage=addslashes($pmessage);	
        			$pmessage=strip_tags($pmessage);

        			$toread=$thepms->readstate;
        			$totrash=0;
        			$totrashoutbox=0;
        			if ($thepms->inbox<0)
        				$totrash=1;
        			if ($thepms->sent_items<0)
        				$totrashoutbox=1;

        			$totrashdate="NULL";
        			if ($totrash) {
        				$totrashdate=uddetime($config->timezone);
        			}
        			$totrashdateoutbox="NULL";
        			if ($totrashoutbox) {
        				$totrashdateoutbox=uddetime($config->timezone);
        			}

        			if($fromid && $toid && $pmessage) {
        				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, toread, totrash, totrashdate, totrashoutbox, totrashdateoutbox) VALUES (".(int)$fromid.", ".(int)$toid.", ".$database->quote(stripslashes($pmessage)).", ".$unixdate.", ".(int)$toread.", ".(int)$totrash.", ".$totrashdate.", ".(int)$totrashoutbox.", ".$totrashdateoutbox.")";
        				$database->setQuery( $sql );
        				$database->execute();
        			}
        		}

        	} elseif ($mypmstype==3) {    // import jim 1.x

        		$sql="SELECT id, whofrom, username AS whoto, date, message, subject, outbox, readstate FROM `#__jim`".$limit;
        		$database->setQuery($sql);
        		$allpms=$database->loadObjectList();
        		foreach($allpms as $thepms) {
        			// convert the usernames saved in the PMS messages to user IDs
        			$sql="SELECT id FROM `#__users` WHERE `username`=".$database->quote((string)$thepms->whofrom);
        			$database->setQuery($sql);
        			$fromid=$database->loadResult();

        			$sql="SELECT id FROM `#__users` WHERE `username`=".$database->quote((string)$thepms->whoto);
        			$database->setQuery($sql);
        			$toid=$database->loadResult();

        			// jim stores date and time in one field
        			$totaldate=$thepms->date;
        			$unixdate=strtotime($totaldate);

        			if ($thepms->subject)
        				$pmessage="[b]".$thepms->subject."[/b]\n\n".$thepms->message;
        			else
        				$pmessage=$thepms->message;

        			$pmessage = self::fixImport($pmessage);

        			$toread=$thepms->readstate;

        			$totrashoutbox=0;
        			if (!$thepms->outbox)
        				$totrashoutbox=1;

        			$totrashdateoutbox="NULL";
        			if ($totrashoutbox)
        				$totrashdateoutbox=uddetime($config->timezone);

        			if($fromid && $toid && $pmessage) {
        				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, toread, totrashoutbox, totrashdateoutbox) VALUES (".(int)$fromid.", ".(int)$toid.", ".$database->quote(stripslashes($pmessage)).", ".$unixdate.", ".(int)$toread.", ".(int)$totrashoutbox.", ".$totrashdateoutbox.")";
        				$database->setQuery( $sql );
        				$database->execute();
        			}
        		}

        	} elseif ($mypmstype==4) {      // import Archaic Binary Private Messages 1.x

        		$sql="SELECT id, sender AS whofrom, usern AS whoto, created, title, text, opened FROM `#__abim_data`".$limit;
        		$database->setQuery($sql);
        		$allpms=$database->loadObjectList();
        		foreach($allpms as $thepms) {
        			// convert the usernames saved in the PMS messages to user IDs
        			$sql="SELECT id FROM `#__users` WHERE `username`=".$database->quote((string)$thepms->whofrom);
        			$database->setQuery($sql);
        			$fromid=$database->loadResult();

        			$sql="SELECT id FROM `#__users` WHERE `username`=".$database->quote((string)$thepms->whoto);
        			$database->setQuery($sql);
        			$toid=$database->loadResult();

        			$totaldate=$thepms->created;
        			$unixdate=strtotime($totaldate);

        			if ($thepms->title)
        				$pmessage="[b]".$thepms->title."[/b]\n\n".$thepms->text;
        			else
        				$pmessage=$thepms->message;

        			$pmessage = self::fixImport($pmessage);

        			$toread=$thepms->opened;

        			if($fromid && $toid && $pmessage) {
        				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, toread) VALUES (".(int)$fromid.", ".(int)$toid.", ".$database->quote(stripslashes($pmessage)).", ".$unixdate.", ".(int)$toread.")";
        				$database->setQuery( $sql );
        				$database->execute();
        			}
        		}

        	} elseif ($mypmstype==5) {   // import JAM

        		// Do not import drafts, but note that one message may have many receivers - improved code by Matias Griese <matias@kunena.com>
        		$sql="SELECT m.id, m.sid, m.outbox, m.subject, m.message, m.datetime, m.system, r.rid, r.state, r.inbox FROM `#__jam` AS m LEFT JOIN `#__jam_receivers` AS r ON r.mid=m.id WHERE draft=0".$limit;
        		$database->setQuery($sql);
        		$allpms=$database->loadObjectList();
        		foreach($allpms as $thepms) { 

        			$toid	= $thepms->rid;
        			$fromid	= $thepms->sid;

        			$archived = 0;
        			$totrash = 0;
        			if ($thepms->inbox==-2) {
        				$archived = 1;
        				$totrash = 1;
        			} elseif ($thepms->inbox==2) {
        				$archived = 1;
        				$totrash = 0;
        			} elseif ($thepms->inbox==-1) {
        				$archived = 0;
        				$totrash = 1;
        			}

        			$totrashdate = "NULL";
        			if ($totrash) {
        				$totrashdate=uddetime($config->timezone);
        			}

                    $totrashoutbox = 0;
                    if ($thepms->outbox<0) {
                        $totrashoutbox = 1;
                    }
                    $totrashdateoutbox = "NULL";
        			if ($totrashoutbox) {
        				$totrashdateoutbox=uddetime($config->timezone);
        			}

        			$totaldate=$thepms->datetime;
        			$unixdate=strtotime($totaldate);

        			if ($thepms->subject)
        				$pmessage="[b]".$thepms->subject."[/b]\n\n".$thepms->message;
        			else
        				$pmessage=$thepms->message;

        			$pmessage = self::fixImport($pmessage);
        			$toread=$thepms->state; 

        			$disablereply=0;
        			$systemflag=0;
        			if ($thepms->system) {
        				$disablereply=1;
        				$systemflag=1;
        			}

        			if($fromid && $toid && $pmessage) {
        				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, toread, systemflag, disablereply, archived, totrash, totrashdate, totrashoutbox, totrashdateoutbox) VALUES (".
        						(int)$fromid.", ".(int)$toid.", ".$database->quote(stripslashes($pmessage)).", ".$unixdate.", ".(int)$toread.", ".(int)$systemflag.", ".(int)$disablereply.", ".(int)$archived.", ".(int)$totrash.", ".$totrashdate.", ".(int)$totrashoutbox.", ".$totrashdateoutbox.")";
        				$database->setQuery( $sql );
        				$database->execute();
        			}
        		}

        	} elseif ($mypmstype==6) {     // import Clexus 2.0

        		$sql="SELECT id, whofrom, userid AS whoto, time, message, subject, readstate FROM `#__mypms`".$limit;
        		$database->setQuery($sql);
        		$allpms=$database->loadObjectList();
        		foreach($allpms as $thepms) {
        			$fromid=$thepms->whofrom;
        			$toid  =$thepms->whoto;

        			// merge the PMS fields date and time into one single unix timestamp
        			$totaldate=$thepms->time;
        			$unixdate=strtotime($totaldate);

        			if ($thepms->subject)
        				$pmessage="[b]".$thepms->subject."[/b]\n\n".$thepms->message;
        			else
        				$pmessage=$thepms->message;

        			$pmessage = self::fixImport($pmessage);

        			$toread=$thepms->readstate;

        			if($fromid && $toid && $pmessage) {
        				if ($fromid==$toid) {
        					$trashoffset=((float)$config->TrashLifespan)*86400;
        					$deletetime=uddetime($config->timezone)-$trashoffset;
        					$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, toread, totrashoutbox, totrashdateoutbox) VALUES (".(int)$fromid.", ".(int)$toid.", ".$database->quote(stripslashes($pmessage)).", ".$unixdate.", ".(int)$toread.", 1, ".$deletetime.")";
        				} else {
        					$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, toread) VALUES (".(int)$fromid.", ".(int)$toid.", ".$database->quote(stripslashes($pmessage)).", ".$unixdate.", ".(int)$toread.")";
        				}
        				$database->setQuery( $sql );
        				$database->execute();
        			}
        		}

        	} elseif ($mypmstype==7) {     // import Missus 1.x

        		$sql = "SELECT m.id, subject, message, senderid, sendername, sendermail, datesended, "
        				."receptorid, broadcast, replied, forwarded, rptr_rstate AS readstate, rptr_tstate AS totrash, sdr_tstate AS totrashoutbox "
        				."FROM `#__missus` AS m JOIN `#__missus_receipt` AS r "
        				."WHERE m.id = r.id AND m.is_draft=0".$limit;
        		$database->setQuery($sql);
        		$allpms=$database->loadObjectList();
        		foreach($allpms as $thepms) {
        			$fromid=$thepms->senderid;
        			$toid  =$thepms->receptorid;

        			$totaldate=$thepms->datesended;
        			$unixdate=strtotime($totaldate);

        			if ($thepms->subject)
        				$pmessage="[b]".$thepms->subject."[/b]\n\n".$thepms->message;
        			else
        				$pmessage=$thepms->message;

        			$pmessage = self::fixImport($pmessage);

        			$toread=$thepms->readstate;
        			$totrash=$thepms->totrash;
        			$totrashoutbox=$thepms->totrashoutbox;

        			$totrashdate="NULL";
        			if ($totrash) {
        				$totrashdate=uddetime($config->timezone);
        			}
        			$totrashdateoutbox="NULL";
        			if ($totrashoutbox) {
        				$totrashdateoutbox=uddetime($config->timezone);
        			}

        			if($fromid && $toid && $pmessage) {
        				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, toread, totrash, totrashdate, totrashoutbox, totrashdateoutbox) VALUES (".(int)$fromid.", ".(int)$toid.", ".$database->quote(stripslashes($pmessage)).", ".$unixdate.", ".(int)$toread.", ".(int)$totrash.", ".$totrashdate.", ".(int)$totrashoutbox.", ".$totrashdateoutbox.")";
        				$database->setQuery( $sql );
        				$database->execute();
        			}
        		}

        	} elseif ($mypmstype==8) {    // import Primezilla 1.0

        		$sql="SELECT id, userid, userid_from, msg_date, msg_time, subject, message, flag_read, flag_deleted FROM `#__primezilla_inbox`".$limit;
        		$database->setQuery($sql);
        		$allpms=$database->loadObjectList();
        		foreach($allpms as $thepms) {
        			$fromid=$thepms->userid_from;
        			$toid  =$thepms->userid;

        			// merge the PMS fields date and time into one single unix timestamp
        			$totaldate=$thepms->msg_date." ".$thepms->msg_time;
        			$unixdate=strtotime($totaldate);

        			if ($thepms->subject)
        				$pmessage="[b]".$thepms->subject."[/b]\n\n".$thepms->message;
        			else
        				$pmessage=$thepms->message;

        			$pmessage = self::fixImport($pmessage);

        			$toread=$thepms->flag_read;
        			$totrash=0;
        			if ($thepms->flag_deleted)
        				$totrash=1;
        			$totrashoutbox=1;

        			$totrashdate="NULL";
        			if ($totrash) {
        				$totrashdate=uddetime($config->timezone);
        			}
        			$totrashdateoutbox="NULL";
        			if ($totrashoutbox) {
        				$totrashdateoutbox=uddetime($config->timezone);
        			}

        			if($fromid && $toid && $pmessage) {
        				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, toread, totrash, totrashdate, totrashoutbox, totrashdateoutbox) VALUES (".(int)$fromid.", ".(int)$toid.", ".$database->quote(stripslashes($pmessage)).", ".$unixdate.", ".(int)$toread.", ".(int)$totrash.", ".$totrashdate.", ".(int)$totrashoutbox.", ".$totrashdateoutbox.")";
        				$database->setQuery( $sql );
        				$database->execute();
        			}
        		}

        	} elseif ($mypmstype==9) {    // import myPMS OS 2.x

        		$sql="SELECT id, whofrom, username AS whoto, date, message, subject, readstate FROM `#__pms`".$limit;
        		$database->setQuery($sql);
        		$allpms=$database->loadObjectList();
        		foreach($allpms as $thepms) {
        			// convert the usernames saved in the PMS messages to user IDs
        			$sql="SELECT id FROM `#__users` WHERE `username`=".$database->quote((string)$thepms->whofrom);
        			$database->setQuery($sql);
        			$fromid=$database->loadResult();

        			$sql="SELECT id FROM `#__users` WHERE `username`=".$database->quote((string)$thepms->whoto);
        			$database->setQuery($sql);
        			$toid=$database->loadResult();

        			$totaldate=$thepms->date;
        			$unixdate=strtotime($totaldate);

        			if ($thepms->subject)
        				$pmessage="[b]".$thepms->subject."[/b]\n\n".$thepms->message;
        			else
        				$pmessage=$thepms->message;

        			$pmessage = self::fixImport($pmessage);

        			$toread=$thepms->readstate;

        			if($fromid && $toid && $pmessage) {
        				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, toread) VALUES (".(int)$fromid.", ".(int)$toid.", ".$database->quote(stripslashes($pmessage)).", ".$unixdate.", ".(int)$toread.")";
        				$database->setQuery( $sql );
        				$database->execute();
        			}
        		}

        	} elseif ($mypmstype==10) {   // import myPMS Pro 1.x

        		$sql="SELECT id, whofrom, username AS whoto, time, message, subject, readstate FROM `#__mypms`".$limit;
        		$database->setQuery($sql);
        		$allpms=$database->loadObjectList();
        		foreach($allpms as $thepms) {
        			// convert the usernames saved in the PMS messages to user IDs
        			$sql="SELECT id FROM `#__users` WHERE `username`=".$database->quote((string)$thepms->whofrom);
        			$database->setQuery($sql);
        			$fromid=$database->loadResult();

        			$sql="SELECT id FROM `#__users` WHERE `username`=".$database->quote((string)$thepms->whoto);
        			$database->setQuery($sql);
        			$toid=$database->loadResult();

        			$totaldate=$thepms->time;
        			$unixdate=strtotime($totaldate);

        			if ($thepms->subject)
        				$pmessage="[b]".$thepms->subject."[/b]\n\n".$thepms->message;
        			else
        				$pmessage=$thepms->message;

        			$pmessage = self::fixImport($pmessage);

        			$toread=$thepms->readstate;

        			$totrash=0;
        			if ($toread==2) {
        				$totrash=1;
        				$toread=1;
        			}
        			$totrashdate="NULL";
        			if ($totrash)
        				$totrashdate=uddetime($config->timezone);

        			if($fromid && $toid && $pmessage) {
        				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, toread, totrash, totrashdate) VALUES (".(int)$fromid.", ".(int)$toid.", ".$database->quote(stripslashes($pmessage)).", ".$unixdate.", ".(int)$toread.", ".(int)$totrash.", ".$totrashdate.")";
        				$database->setQuery( $sql );
        				$database->execute();
        			}
        		}

        	} elseif ($mypmstype==11) {    // import jim reloaded 1.x

        		$sql="SELECT id, whofrom, username AS whoto, date, message, subject, inbox, outbox, readstate FROM `#__jim`".$limit;
        		$database->setQuery($sql);
        		$allpms=$database->loadObjectList();
        		foreach($allpms as $thepms) {
        			// convert the usernames saved in the PMS messages to user IDs
        			$sql="SELECT id FROM `#__users` WHERE `username`=".$database->quote((string)$thepms->whofrom);
        			$database->setQuery($sql);
        			$fromid=$database->loadResult();

        			$sql="SELECT id FROM `#__users` WHERE `username`=".$database->quote((string)$thepms->whoto);
        			$database->setQuery($sql);
        			$toid=$database->loadResult();

        			// jim stores date and time in one field
        			$totaldate=$thepms->date;
        			$unixdate=strtotime($totaldate);

        			if ($thepms->subject)
        				$pmessage="[b]".$thepms->subject."[/b]\n\n".$thepms->message;
        			else
        				$pmessage=$thepms->message;

        			$pmessage = self::fixImport($pmessage);

        			$toread=$thepms->readstate;

        			$totrash=0;
        			if (!$thepms->inbox)
        				$totrash=1;

        			$totrashoutbox=0;
        			if (!$thepms->outbox)
        				$totrashoutbox=1;

        			$totrashdate="NULL";
        			if ($totrash)
        				$totrashdate=uddetime($config->timezone);
        			$totrashdateoutbox="NULL";
        			if ($totrashoutbox)
        				$totrashdateoutbox=uddetime($config->timezone);

        			if($fromid && $toid && $pmessage) {
        				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, toread, totrash, totrashdate, totrashoutbox, totrashdateoutbox) VALUES (".(int)$fromid.", ".(int)$toid.", ".$database->quote(stripslashes($pmessage)).", ".$unixdate.", ".(int)$toread.", ".(int)$totrash.", ".$totrashdate.", ".(int)$totrashoutbox.", ".$totrashdateoutbox.")";
        				$database->setQuery( $sql );
        				$database->execute();
        			}
        		}

        	} elseif ($mypmstype==12) {   // import myPMS Enhanced 1.x

        		$sql="SELECT id, whofrom, username AS whoto, date, time, message, subject, readstate, inbox, sent_items FROM `#__pms`".$limit;
        		$database->setQuery($sql);
        		$allpms=$database->loadObjectList();
        		foreach($allpms as $thepms) {
        			// convert the usernames saved in the PMS messages to user IDs
        			$sql="SELECT id FROM `#__users` WHERE `username`=".$database->quote((string)$thepms->whofrom);
        			$database->setQuery($sql);
        			$fromid=$database->loadResult();

        			$sql="SELECT id FROM `#__users` WHERE `username`=".$database->quote((string)$thepms->whoto);
        			$database->setQuery($sql);
        			$toid=$database->loadResult();

        			// merge the PMS fields date and time into one single unix timestamp
        			$totaldate=$thepms->date." ".$thepms->time;
        			$unixdate=strtotime($totaldate);

        			if ($thepms->subject)
        				$pmessage="[b]".$thepms->subject."[/b]\n\n".$thepms->message;
        			else
        				$pmessage=$thepms->message;

        			$pmessage = self::fixImport($pmessage);

        			$toread=$thepms->readstate;

        			$totrash=0;
        			$totrashoutbox=0;
        			if ($thepms->inbox<0)
        				$totrash=1;
        			if ($thepms->sent_items<0)
        				$totrashoutbox=1;

        			$totrashdate="NULL";
        			if ($totrash) {
        				$totrashdate=uddetime($config->timezone);
        			}
        			$totrashdateoutbox="NULL";
        			if ($totrashoutbox) {
        				$totrashdateoutbox=uddetime($config->timezone);
        			}

        			if($fromid && $toid && $pmessage) {
        				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, toread, totrash, totrashdate, totrashoutbox, totrashdateoutbox) VALUES (".(int)$fromid.", ".(int)$toid.", ".$database->quote(stripslashes($pmessage)).", ".$unixdate.", ".(int)$toread.", ".(int)$totrash.", ".$totrashdate.", ".(int)$totrashoutbox.", ".$totrashdateoutbox.")";
        				$database->setQuery( $sql );
        				$database->execute();
        			}
        		}

        	} elseif ($mypmstype==13) {    // import JomSocial 1.x

        		$sql = "SELECT m.posted_on AS thedatetime, m.subject, m.body, r.msg_from AS fromid, r.to AS toid, "
        				."r.is_read AS readstate, r.deleted AS deletestate, m.deleted AS deletestateoutbox "
        				."FROM `#__community_msg` AS m JOIN `#__community_msg_recepient` AS r "
        				."WHERE m.id=r.msg_id".$limit;
        		$database->setQuery($sql);
        		$allpms=$database->loadObjectList();
        		foreach($allpms as $thepms) {
        			$fromid = $thepms->fromid;
        			$toid   = $thepms->toid;

        			// convert into unix timestamp
        			$totaldate = $thepms->thedatetime;
        			$unixdate=strtotime($totaldate);

        			if ($thepms->subject)
        				$pmessage="[b]".$thepms->subject."[/b]\n\n".$thepms->body;
        			else
        				$pmessage=$thepms->body;

        			$pmessage = self::fixImport($pmessage);

        			$toread = $thepms->readstate;

        			$totrash=0;
        			$totrashoutbox=0;
        			if ($thepms->deletestate==1)
        				$totrash=1;
        			if ($thepms->deletestateoutbox==1)
        				$totrashoutbox=1;

        			$totrashdate="NULL";
        			if ($totrash)
        				$totrashdate=uddetime($config->timezone);

        			$totrashdateoutbox="NULL";
        			if ($totrashoutbox)
        				$totrashdateoutbox=uddetime($config->timezone);

        			if($fromid && $toid && $pmessage) {
        				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, toread, totrash, totrashdate, totrashoutbox, totrashdateoutbox) VALUES (".(int)$fromid.", ".(int)$toid.", ".$database->quote(stripslashes($pmessage)).", ".$unixdate.", ".(int)$toread.", ".(int)$totrash.", ".$totrashdate.", ".(int)$totrashoutbox.", ".$totrashdateoutbox.")";
        				$database->setQuery( $sql );
        				$database->execute();
        			}
        		}

        	} elseif ($mypmstype==14) {   // import Messaging 1.x

        		$sql = "SELECT date AS thedatetime, subject, message AS body, idFrom AS fromid, idTo AS toid, "
        				."seen AS readstate FROM `#__messaging`".$limit;
        		$database->setQuery($sql);
        		$allpms=$database->loadObjectList();
        		foreach($allpms as $thepms) {
        			$fromid = $thepms->fromid;
        			$toid   = $thepms->toid;

        			// convert into unix timestamp
        			$totaldate = $thepms->thedatetime;
        			$unixdate=strtotime($totaldate);

        			if ($thepms->subject)
        				$pmessage="[b]".$thepms->subject."[/b]\n\n".$thepms->body;
        			else
        				$pmessage=$thepms->body;

        			$pmessage = self::fixImport($pmessage);

        			$toread = $thepms->readstate;

        			$totrash=0;
        			$totrashoutbox=0;
        			$totrashdate="NULL";
        			$totrashdateoutbox="NULL";

        			if($fromid && $toid && $pmessage) {
        				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, toread, totrash, totrashdate, totrashoutbox, totrashdateoutbox) VALUES (".(int)$fromid.", ".(int)$toid.", ".$database->quote(stripslashes($pmessage)).", ".$unixdate.", ".(int)$toread.", ".(int)$totrash.", ".$totrashdate.", ".(int)$totrashoutbox.", ".$totrashdateoutbox.")";
        				$database->setQuery( $sql );
        				$database->execute();
        			}
        		}

        	} elseif ($mypmstype==15) {    // import CD Pure Messenger 1.x

        		$sql = "SELECT from_created AS thedatetime, message AS body, from_id AS fromid, to_id AS toid, "
        				."to_read AS readstate, from_deleted, to_deleted FROM `#__cdpuremessenger`".$limit;
        		$database->setQuery($sql);
        		$allpms=$database->loadObjectList();
        		foreach($allpms as $thepms) {
        			$fromid = $thepms->fromid;
        			$toid   = $thepms->toid;

        			// convert into unix timestamp
        			$totaldate = $thepms->thedatetime;
        			$unixdate=strtotime($totaldate);

        			$pmessage=$thepms->body;
        			$pmessage = self::fixImport($pmessage);

        			$toread = $thepms->readstate;

        			$totrash=0;
        			$totrashoutbox=0;
        			if ($thepms->to_deleted==1)
        				$totrash=1;
        			if ($thepms->from_deleted==1)
        				$totrashoutbox=1;

        			$totrashdate="NULL";
        			if ($totrash)
        				$totrashdate=uddetime($config->timezone);

        			$totrashdateoutbox="NULL";
        			if ($totrashoutbox)
        				$totrashdateoutbox=uddetime($config->timezone);

        			if($fromid && $toid && $pmessage) {
        				$sql="INSERT INTO `#__uddeim` (fromid, toid, message, datum, toread, totrash, totrashdate, totrashoutbox, totrashdateoutbox) VALUES (".(int)$fromid.", ".(int)$toid.", ".$database->quote(stripslashes($pmessage)).", ".$unixdate.", ".(int)$toread.", ".(int)$totrash.", ".$totrashdate.", ".(int)$totrashoutbox.", ".$totrashdateoutbox.")";
        				$database->setQuery( $sql );
        				$database->execute();
        			}
        		}
        	}

        // Persist only the import completion flag, not the normalized runtime configuration.
        require_once JPATH_ADMINISTRATOR . '/components/com_uddeim/DatabaseConfigMaintenance.php';
        (new \DatabaseConfigMaintenance($database, new \DatabaseConfigReader($database, $config)))->markImportCompleted();
        $config->pmsimportdone = 1;
    }

    /** Converts the HTML of imported messages to uddeIM's BB code and plain text. */
    private static function fixImport($pmessage)
    {
    	$pmessage=str_replace("<p>", "", $pmessage);
    	$pmessage=str_replace("</p>", "\n\n", $pmessage);
    	$pmessage=str_replace(array("<br />", "<br/>", "<br>"), "\n", $pmessage);
    	$pmessage=str_replace(array("<hr />", "<hr/>", "<hr>"), str_repeat("-", 20)."\n", $pmessage);
    	$pmessage=str_replace("<b>", "[b]", $pmessage);
    	$pmessage=str_replace("</b>", "[/b]", $pmessage);
    	$pmessage=str_replace("&nbsp;", " ", $pmessage);
    	// add slashes (but strip them first to avoid double slashes if they have already been added)
    	$pmessage=stripslashes($pmessage);
    	$pmessage=addslashes($pmessage);
    	$pmessage=strip_tags($pmessage);
    	$pmessage=preg_replace("%\n(\s*\n)+%", "\n\n", $pmessage);
    	return $pmessage;
    }
}
