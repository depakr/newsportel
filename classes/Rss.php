<?php
include 'system/function.php';
  class RSS extends Functions
  { 
 
  function __construct(){
   parent::__construct();
  }

    public function GetFeed() 
    { 
        return $this->getDetails().$this->getItems(); 
    }
    
 
    private function getDetails() 
    { 
       date_default_timezone_set('Asia/Katmandu');
       
        $result = $this->db->query("select * from n01news where  scheduled=0 and n01draft=0 GROUP BY n01title order by  uin desc limit 0,19");
         while($row = $result->fetch()){ 
         { 
            $details='<?xml version="1.0" encoding="UTF-8"  ?> 
                <rss version="2.0" xmlns:content="http://purl.org/rss/1.0/modules/content/"
	xmlns:wfw="http://wellformedweb.org/CommentAPI/"
	xmlns:dc="http://purl.org/dc/elements/1.1/"
	xmlns:atom="http://www.w3.org/2005/Atom"
	xmlns:sy="http://purl.org/rss/1.0/modules/syndication/"
	xmlns:slash="http://purl.org/rss/1.0/modules/slash/"> 
	       <channel> 
                 <atom:link href="http://www.baahrakhari.com/feed" rel="self" type="application/rss+xml" />
                         <title>बाह्रखरी : http://www.baahrakhari.com/ </title> 
                         <link>'.SITE_URL.'</link> 
                         <description>साँवा अक्षर (कखरा)मा बाह्रखरी (मात्रा) मिल्नाले भाषा समृद्ध र अर्थपूर्ण बनेजस्तै देशको समाजिक, राजनीतिक, आर्थिक र अन्य क्षेत्रको स्थूल स्वरूपलाई विवेचनात्मक दृष्टिबाट अथ्र्याइएमा मात्र जनताले देशको गति र शासनको नियत बुझ्ने विश्वास लिएर त्यसको भित्री एवं समग्र स्वरूप जनता समक्ष प्रस्तुत गर्ने जमर्कोमा यो अनलाइन खबर पत्रिका बाह्रखरी उपस्थित भएको छ ।</description>'; 
          } 
         // echo $details;
           return $details; 
     } 
    }

     private function getItems() 
     { 
        $result = $this->db->query("select * from n01news where uin!=7057 and scheduled=0 and n01draft=0 GROUP BY n01title order by  uin desc limit 0,19");
        $items = ''; 
          while($row = $result->fetch()) 
           { 
             
             $pubDate =  gmdate(DATE_RSS, strtotime($row['mytime']));
            $desc_str= substr(strip_tags(stripslashes($row['n01desc'])),0,1000);
            $desc= substr($desc_str,0,strrpos($desc_str,' '));
            $items .= '<item> 

                <title>'. stripslashes($row['n01title']).'</title> 
                 <link>'.SITE_URL.'/news-details/'.$row['uin'].'/'.$row['posted_on'].'</link>
              <guid isPermaLink="false">'.SITE_URL.'/news-details/'.$row['uin'].'/'.$row['posted_on'].'</guid> 
               <description><![CDATA['.$desc.'...]]></description> 
                  
               
               <pubDate>'.$pubDate.'</pubDate>
            </item>'; 
        } 
        $items .= '</channel> 
                </rss>'; 
	        return $items; 
            }
	}