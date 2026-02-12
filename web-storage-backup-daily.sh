#!/bin/sh

domains1=("darmist.com" "ranadepto.com" "concentrate.today" "research.academy" "meal.report" "downloader.name"  "profdrmdnurulhuda.com" "kmamun.com" "elevatedmindzone.com" "suchita.space" "drsaddam.com" "epdl.darmist.com"  "wp4.darmist.com" "organicmart.online"      "shakhaeat.darmist.com"  "genius.darmist.com"  "weblogic.run"   "ahsanhabib.space" "removebg.click"     "1001web.darmist.com" "wp3.darmist.com")
domains2=("darmist_com" "ranadepto_com" "concentrate_today" "research_academy" "meal_report" "downloader_name"  "profdrmdnurulhuda_com" "kmamun_com" "elevatedmindzone_com" "suchita_space" "drsaddam_com" "epdl_darmist_com"  "wp4_darmist_com" "organicmart_online"     "shakhaeat_darmist_com"  "genius_darmist_com"  "weblogic_run"   "ahsanhabib_space" "removebg_click"     "1001web_darmist_com" "wp3_darmist_com")

for i in ${!domains1[@]}; do
  cd /var/public/${domains2[$i]}/${domains1[$i]}/
  tar vcfz backup-daily.tar.gz www 2>&1 | grep -v  "ignored" > web-storage-backup-daily.msg
  DOMAIN="${domains1[$i]}" FILE_PATH="backup-daily.tar.gz" /var/scripts/google-drive-backup.sh
done

