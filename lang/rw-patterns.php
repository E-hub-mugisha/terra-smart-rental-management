<?php

/*
 * Kinyarwanda translations for phrases that contain names, numbers, amounts
 * or dates, used by App\Support\Translation\Translator after the exact
 * phrases in lang/rw.json.
 *
 * Each key is a regex matched against the whole (whitespace-squashed) text.
 * {1}, {2}… in the value are replaced by the captured groups; a captured
 * group is itself translated when it is a known phrase ("Pending" → "Bitegereje").
 * Keep the most specific patterns first: the first match wins.
 */

return [
    // ---- Counts, paging, time --------------------------------------------
    '/^Showing (\d+) to (\d+) of (\d+) results$/' => 'Hagaragazwa {1} kugeza kuri {2} mu {3}',
    '/^Showing (\d+)[–-](\d+) of (\d+)$/u' => 'Hagaragazwa {1}–{2} mu {3}',
    '/^Page (\d+) of (\d+)$/' => 'Ipaji {1} muri {2}',
    '/^(\d+) new$/' => '{1} bishya',
    '/^(\d+) unread$/' => '{1} bitarasomwa',
    '/^(\d+) results?$/' => 'Ibisubizo {1}',
    '/^(\d+) (?:minute|min)s? ago$/' => 'Hashize iminota {1}',
    '/^(\d+) hours? ago$/' => 'Hashize amasaha {1}',
    '/^(\d+) days? ago$/' => 'Hashize iminsi {1}',
    '/^(\d+) weeks? ago$/' => 'Hashize ibyumweru {1}',
    '/^(\d+) months? ago$/' => 'Hashize amezi {1}',
    '/^(\d+) years? ago$/' => 'Hashize imyaka {1}',
    '/^(\d+) seconds? ago$/' => 'Hashize amasegonda {1}',
    '/^(\d+) days?$/' => 'Iminsi {1}',
    '/^(\d+) months?$/' => 'Amezi {1}',
    '/^(\d+) years?$/' => 'Imyaka {1}',
    '/^(\d+) days? left$/' => 'Hasigaye iminsi {1}',
    '/^(\d+) days? late$/' => 'Yatinze iminsi {1}',
    '/^(\d+) days? overdue$/' => 'Byarenze igihe iminsi {1}',
    '/^Due in (\d+) days?$/' => 'Bigomba kwishyurwa mu minsi {1}',
    '/^(\d+) units?$/' => 'Inzu {1}',
    '/^(\d+) properties$|^(\d+) property$/' => 'Imitungo {1}{2}',
    '/^(\d+) tenants?$/' => 'Abakodesha {1}',
    '/^(\d+) leases?$/' => 'Amasezerano {1}',
    '/^(\d+) invoices?$/' => 'Fagitire {1}',
    '/^(\d+) payments?$/' => 'Ubwishyu {1}',
    '/^(\d+) requests?$/' => 'Ibyifuzo {1}',
    '/^(\d+) applications?$/' => 'Ubusabe {1}',
    '/^(\d+) buildings?$/' => 'Inyubako {1}',
    '/^(\d+) floors?$/' => 'Amagorofa {1}',
    '/^(\d+) employees?$/' => 'Abakozi {1}',
    '/^(\d+) files?$/' => 'Dosiye {1}',
    '/^(\d+) bedrooms?$/' => 'Ibyumba {1} byo kuraramo',
    '/^(\d+) bathrooms?$/' => 'Ubwiherero {1}',
    '/^Since (.+)$/' => 'Kuva {1}',
    '/^Step (\d+) of (\d+)$/' => 'Intambwe ya {1} kuri {2}',

    // ---- Greetings ---------------------------------------------------------
    '/^Welcome back, (.+?)([!.]?)$/u' => 'Murakaza neza nanone, {1}{2}',
    '/^Welcome, (.+?)([!.]?)$/u' => 'Murakaza neza, {1}{2}',
    '/^Hello,? (.+?)([!,.]?)$/u' => 'Muraho {1}{2}',
    '/^Good (?:morning|afternoon|evening),? (.+?)([!.]?)$/u' => 'Muraho {1}{2}',

    // ---- Credentials --------------------------------------------------------
    '/^New login details were emailed to (.+)\.$/' => 'Amakuru mashya yo kwinjira yoherejwe kuri {1}.',
    '/^Login details were reset and emailed to (.+)\.$/' => 'Amakuru yo kwinjira yahinduwe kandi yoherejwe kuri {1}.',
    '/^The password for (.+) was reset, but the email could not be sent\.(.*)$/' => 'Ijambo ry\'ibanga rya {1} ryahinduwe, ariko imeyili ntiyashoboye koherezwa.{2}',
    '/^(.+) was created and the credentials were emailed to (.+)\.$/' => '{1} yakozwe kandi amakuru yo kwinjira yoherejwe kuri {2}.',

    // ---- Places --------------------------------------------------------------
    '/^Unit (\S+), (.+)$/' => 'Inzu {1}, {2}',
    '/^Unit (\S+)$/' => 'Inzu {1}',
    '/^Manager assigned to (.+)$/' => 'Ucunga yashinzwe {1}',

    // ---- Rent & invoices ------------------------------------------------------
    '/^New rent invoice (\S+)$/' => 'Fagitire nshya y\'ubukode {1}',
    '/^Subscription invoice (\S+)$/' => 'Fagitire y\'ifatabuguzi {1}',
    '/^Rent due in (\d+) days?$/' => 'Ubukode bugomba kwishyurwa mu minsi {1}',
    '/^(.+) for (.+) is due on (.+)\.$/' => '{1} ya {2} igomba kwishyurwa ku wa {3}.',
    '/^(.+) for (.+) is (\d+) days? overdue\. Please pay as soon as possible\.$/' => '{1} ya {2} byarenze igihe iminsi {3}. Ishyura vuba bishoboka.',
    '/^(.+) is due on (.+)\.$/' => '{1} bigomba kwishyurwa ku wa {2}.',
    '/^Invoice (\S+) \((.+)\) was due on (.+)\. Please pay to keep your account active\.$/' => 'Fagitire {1} ({2}) yagombaga kwishyurwa ku wa {3}. Ishyura kugira ngo konti yawe ikomeze gukora.',
    '/^We received (.+) by (.+)\. Thank you\.$/' => 'Twakiriye {1} binyuze kuri {2}. Murakoze.',
    '/^Payment of (.+) received$/' => 'Ubwishyu bwa {1} bwakiriwe',
    '/^Payment (\S+) of (.+) has been recorded against invoice (\S+)\.?$/' => 'Ubwishyu {1} bwa {2} bwanditswe kuri fagitire {3}.',

    // ---- Leases -------------------------------------------------------------------
    '/^Lease (\S+) for (.+) is waiting for your review and acceptance\.$/' => 'Amasezerano {1} ya {2} ategereje ko uyasuzuma kandi uyemera.',
    '/^(.+) accepted lease (\S+) for (.+)\. It is ready for activation\.$/' => '{1} yemeye amasezerano {2} ya {3}. Ariteguye gutangizwa.',
    '/^Welcome home! Lease (\S+) for (.+) is active from (.+)\.$/' => 'Murakaza neza mu rugo! Amasezerano {1} ya {2} arakora guhera ku wa {3}.',
    '/^Lease (\S+) for (.+) has been terminated\.$/' => 'Amasezerano {1} ya {2} yaseshwe.',
    '/^New terms for (.+): until (.+) at (.+) per month\. Review and accept in your lease\.$/' => 'Amabwiriza mashya ya {1}: kugeza ku wa {2} ku {3} ku kwezi. Suzuma kandi wemere mu masezerano yawe.',
    '/^(.+) accepted the renewal for (.+) until (.+)\.$/' => '{1} yemeye kongera amasezerano ya {2} kugeza ku wa {3}.',
    '/^Your renewal request for (.+) was declined\.(.*)$/' => 'Icyifuzo cyawe cyo kongera amasezerano ya {1} cyanzwe.{2}',
    '/^(.+) plans to move out of (.+) on (.+)\. Plan the move-out inspection\.$/' => '{1} ateganya kuva muri {2} ku wa {3}. Tegura igenzura ryo kuva mu nzu.',
    '/^Your notice to leave (.+) on (.+) was received\. We will contact you about the move-out inspection\.$/' => 'Integuza yawe yo kuva muri {1} ku wa {2} yakiriwe. Tuzakuvugisha ku byerekeye igenzura ryo kuva mu nzu.',
    '/^(.+) withdrew their (.+) for (.+)\.$/' => '{1} yakuyeho {2} ya {3}.',
    '/^Your lease now runs until (.+)\.?$/' => 'Amasezerano yawe ubu agera ku wa {1}.',

    // ---- Applications ----------------------------------------------------------------
    '/^(.+) applied for (.+)\.$/' => '{1} yasabye {2}.',
    '/^Good news! Your application for (.+) was approved\. Your lease will follow shortly\.$/' => 'Inkuru nziza! Ubusabe bwawe bwa {1} bwemejwe. Amasezerano yawe azakurikira vuba.',
    '/^Your application for (.+) was not successful this time\.$/' => 'Ubusabe bwawe bwa {1} ntibwagenze neza kuri iyi nshuro.',
    '/^(.+) is now available\. Share the listing to find a new tenant\.$/' => '{1} ubu iraboneka. Sangiza itangazo kugira ngo ubone umukodesha mushya.',

    // ---- Maintenance -------------------------------------------------------------------
    '/^New maintenance request: (.+)$/' => 'Icyifuzo gishya cyo gusana: {1}',
    '/^New job: (.+)$/' => 'Umurimo mushya: {1}',
    '/^(\w+) priority request from (.+) for (.+)\.$/' => 'Icyifuzo ({1}) kivuye kuri {2} kuri {3}.',
    '/^(\w+) priority · (.+)\. Open the job for details and the tenant contact\.$/u' => 'Icyihutirwa {1} · {2}. Fungura umurimo urebe ibisobanuro na nimero y\'umukodesha.',
    '/^Your request "(.+)" \((\S+)\) is now ([^.]+)\.(?: Visit scheduled for (.+)\.)?$/' => 'Icyifuzo cyawe "{1}" ({2}) ubu kiri {3}. {4}',
    '/^(.+) will handle "(.+)"\.(?: Contact: (.+)\.)?$/' => '{1} azakora kuri "{2}". {3}',
    '/^Visit scheduled for (.+)$/' => 'Gusura byateganyijwe ku wa {1}',

    // ---- Inspections & documents ---------------------------------------------------------
    '/^(.+) confirmed the (.+) for (.+)\.$/' => '{1} yemeje {2} ya {3}.',
    '/^Your deposit for (.+) has been settled: (.+) refunded after (.+) in deductions\.$/' => 'Ingwate yawe ya {1} yakemuwe: hasubijwe {2} nyuma yo gukuraho {3}.',
    '/^(.+) uploaded a (.+) for verification\.$/' => '{1} yohereje {2} ngo igenzurwe.',
    '/^Your (.+) has been verified\.$/' => '{1} yawe yagenzuwe.',
    '/^(.+) has been added to your documents\. You can view or download it at any time\.$/' => '{1} yongewe mu nyandiko zawe. Ushobora kuyireba cyangwa kuyikuramo igihe icyo ari cyo cyose.',

    // ---- Messages -------------------------------------------------------------------------
    '/^New message from (.+)$/' => 'Ubutumwa bushya buvuye kuri {1}',

    // ---- Properties, roles, team -------------------------------------------------------------
    '/^You were assigned to (.+)$/' => 'Washinzwe {1}',
    '/^(.+) was added to your portfolio on Terra\.$/' => '{1} wongewe mu mitungo yawe kuri Terra.',
    '/^You are now a property manager for (.+)\. Its units, tenants and requests appear in your portal\.$/' => 'Ubu uri ucunga umutungo wa {1}. Inzu zawo, abakodesha n\'ibyifuzo bigaragara ku rubuga rwawe.',
    '/^(.+) now manages (.+)\.$/' => '{1} ubu acunga {2}.',
    '/^You are now the (.+) for (.+)\.(.*)$/' => 'Ubu uri {1} wa {2}.{3}',
    '/^Your commission rate is (.+)\.$/' => 'Igipimo cya komisiyo yawe ni {1}.',
    '/^Your Terra account changed from (.+) to (.+)\. Some menus and pages may look different\.$/' => 'Konti yawe ya Terra yahinduwe kuva kuri {1} ijya kuri {2}. Menyu zimwe n\'amapaji bishobora kugaragara ukundi.',
    '/^New (.+) registered in the field$/' => '{1} mushya yandikiwe ku murima',
    '/^(.+) registered (.+) as a property (.+)\.$/' => '{1} yanditse {2} nka {3} w\'umutungo.',
    '/^(.+) is verified on Terra\. Property managers will see the verified badge on your profile\.$/' => '{1} yagenzuwe kuri Terra. Abacunga imitungo bazabona ikimenyetso cy\'uwagenzuwe ku mwirondoro wawe.',
    '/^The verified badge was removed from (.+)\. Contact the Terra team for details\.$/' => 'Ikimenyetso cy\'uwagenzuwe cyakuweho kuri {1}. Vugana n\'itsinda rya Terra ngo umenye byinshi.',
    '/^(.+) will not receive new jobs while suspended\. Contact the Terra team for details\.$/' => '{1} ntazakira imirimo mishya mu gihe yahagaritswe by\'agateganyo. Vugana n\'itsinda rya Terra ngo umenye byinshi.',
    '/^(.+) can receive new jobs again\.$/' => '{1} ashobora kongera kwakira imirimo mishya.',

    // ---- HR -----------------------------------------------------------------------------------
    '/^Salary paid for (.+)$/' => 'Umushahara wa {1} wishyuwe',
    '/^Your net pay of (.+) for (.+) has been paid\. Your payslip is ready\.$/' => 'Umushahara wawe ugera mu ntoki wa {1} w\'{2} wishyuwe. Urupapuro rwawe rw\'umushahara ruriteguye.',
    '/^A commission of (.+) was recorded for you and is awaiting approval\.$/' => 'Komisiyo ya {1} yakwandikiwe kandi itegereje kwemezwa.',
    '/^Your commission of (.+) was approved\.$/' => 'Komisiyo yawe ya {1} yemejwe.',
    '/^Your commission of (.+) was paid(.*)\.$/' => 'Komisiyo yawe ya {1} yishyuwe{2}.',
    '/^The commission of (.+) was cancelled\.$/' => 'Komisiyo ya {1} yahagaritswe.',

    // ---- Subscriptions ------------------------------------------------------------------------
    '/^Agreement (\S+) \((.+)\), (.+) per (year|quarter|month)\.$/' => 'Amasezerano {1} ({2}), {3} ku {4}.',

    // ---- Listings & structure ---------------------------------------------------------------------
    '/^(\d+) of (\d+) units available$/' => 'Inzu {1} muri {2} ziraboneka',
    '/^(\d+) units? available$/' => 'Inzu {1} ziraboneka',
    '/^(\d+) available$/' => '{1} ziraboneka',
    '/^from RWF ([\d,.]+)$/' => 'guhera kuri RWF {1}',
    '/^(\d+) beds?$/' => 'Ibitanda {1}',
    '/^(\d+) baths?$/' => 'Ubwogero {1}',
    '/^(\d+) properties found$/' => 'Imitungo {1} yabonetse',
    '/^(\d+) planned floors$/' => 'Amagorofa {1} ateganyijwe',
    '/^(\d+) registered$/' => '{1} yanditswe',
    '/^Code (\S+)$/' => 'Kode {1}',
    '/^Show photo (\d+)$/' => 'Erekana ifoto ya {1}',
    '/^Bedroom (\d+)$/' => 'Icyumba cyo kuraramo {1}',
    '/^Bathroom (\d+)$/' => 'Ubwiherero {1}',
    '/^Messages, (\d+) unread$/' => 'Ubutumwa, {1} butarasomwa',
    '/^Created (.+)$/' => 'Byakozwe ku wa {1}',
    '/^(\d+) clauses$/' => 'Ingingo {1}',
    '/^(\d+) to verify$/' => '{1} byo kugenzura',
    '/^(\d+) entries$/' => 'Inyandiko {1}',
    '/^(\d+) items?$/' => 'Ibintu {1}',
    '/^(\d+) hours?$/' => 'Amasaha {1}',
    '/^(\d+) photos?$/' => 'Amafoto {1}',
    '/^(\d+) fields?$/' => 'Ibice {1}',
    '/^(\d+) of (\d+) rentable$/' => '{1} muri {2} zikodeshwa',
    '/^(\d+) of (\d+) occupied$/' => '{1} muri {2} zituwe',
    '/^(\d+)\/(\d+) floors$/' => 'Amagorofa {1}/{2}',
    '/^Floor (\d+)$/' => 'Igorofa {1}',
    '/^Showing (\d+)[–-](\d+) of (\d+) (\w+)$/u' => 'Hagaragazwa {1}–{2} mu {3} ({4})',
    '/^Showing (\d+) to (\d+) of (\d+) (\w+)$/' => 'Hagaragazwa {1} kugeza kuri {2} mu {3} ({4})',
    '/^Waiting (\d+) days?$/' => 'Bimaze iminsi {1} bitegereje',
    '/^Linked \(#(\d+)\)$/' => 'Bihujwe (#{1})',
    '/^Lease #(\d+)$/' => 'Amasezerano #{1}',
    '/^lease (\S+)$/' => 'amasezerano {1}',
    '/^Renew for (\d+) months$/' => 'Ongera amasezerano amezi {1}',
    '/^Day (\d+) of each month$/' => 'Umunsi wa {1} wa buri kwezi',
    '/^Day (\d+) of the payment month$/' => 'Umunsi wa {1} w\'ukwezi kw\'ubwishyu',
    '/^Overdue (\d+)[–-](\d+) days$/u' => 'Byarenze igihe iminsi {1}–{2}',
    '/^Overdue (\d+)\+ days$/' => 'Byarenze igihe iminsi irenga {1}',
    '/^Expiring in (\d+) days$/' => 'Birarangira mu minsi {1}',
    '/^([\d.]+)% occupancy rate$/' => 'Igipimo cy\'imiturire {1}%',
    '/^New end date \(now (.+)\)$/' => 'Itariki nshya yo kurangira (ubu ni {1})',
    '/^The database is up to date\. (\d+) migrations have run\.$/' => 'Database ivuguruye. Amavugurura {1} yarakozwe.',
    '/^Accepted on (.+?)\. (.+)$/' => 'Byemewe ku wa {1}. {2}',
    '/^(\d+) files? on record$/' => 'Dosiye {1} zanditswe',
    '/^Code (\S+) · (.+)$/u' => 'Kode {1} · {2}',
    '/^(\w+) priority request for (.+)\.$/' => 'Icyifuzo ({1}) kuri {2}.',
    '/^A tenant would like to renew the lease for (.+) for (\d+) months\.$/' => 'Umukodesha arifuza kongera amasezerano ya {1} amezi {2}.',
    '/^Photos of (.+), unit (\S+)$/' => 'Amafoto ya {1}, inzu {2}',
    '/^Map of (.+)$/' => 'Ikarita ya {1}',
    '/^to (\d{1,2} \w{3} \d{4})$/' => 'kugeza ku wa {1}',
    '/^Add (.+) to HR$/' => 'Ongera {1} muri HR',
    '/^Actions for (.+)$/' => 'Ibikorwa kuri {1}',
    '/^Send (.+) new login details by email\? Their current password will stop working\.$/' => 'Wohereza {1} amakuru mashya yo kwinjira kuri imeyili? Ijambo ry\'ibanga ririho rizareka gukora.',
    '/^Sent (.+) ago\. (.+)$/' => 'Byoherejwe hashize {1}. {2}',
    '/^Assigned to (.+)\.$/' => 'Byashinzwe {1}.',
    '/^Reset & resend login details for (.+)\?$/' => 'Uhindura kandi ukongera kohereza amakuru yo kwinjira ya {1}?',

    // ---- Generic flash messages with a name in front ---------------------------------------------
    '/^(.+) (?:has been|was) (created|updated|deleted|archived|approved|rejected|activated|deactivated|suspended|restored) successfully\.$/' => '{1}: {2} neza.',
    '/^(.+) (?:has been|was) (created|updated|deleted|archived|approved|rejected|activated|deactivated|suspended|restored)\.$/' => '{1}: {2}.',

    // ---- Last resort: translate the pieces around numbers and labels -------------------------------
    '/^(.+?) \((\d+)\)$/' => '{1} ({2})',
    '/^([A-Za-z][^:]{1,40}): (.+)$/' => '{1}: {2}',
    '/^(\d+) ([A-Za-z].*)$/' => '{2} {1}',
];
