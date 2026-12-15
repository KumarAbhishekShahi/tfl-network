<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\DB;

final class Demo
{
    public static function load(): void
    {
        DB::tx(function () {
            $p = [];
            foreach (pillars() as $row) $p[$row['slug']] = (int)$row['id'];
            $people = [
                ['Ananya','Rao','Infosys','VP, Learning & Development','Bengaluru','Corporate L&D, leadership programmes, AI literacy','learning design, corporate training, budgets','Can sponsor a corporate AI-SDLC cohort; knows L&D heads across IT services','Share Academy curriculum; invite as guest judge',['academy','aiadoption'],'l&d, enterprise, decision-maker',5,21,-3],
                ['Vikram','Mehta','Razorpay','Director of Engineering','Bengaluru','Leads 120-person payments platform org','platform engineering, devex, sre, ai coding tools','Pilot site for AI-SDLC; can give a case study and testimonial','Help him design AI code-review rollout',['aisdlc','excellence'],'cto-track, fintech, pilot',4,30,-12],
                ['Priya','Nair','Freelance','Brand & Motion Designer','Kochi','Designs brands and explainer videos for edtech','branding, motion design, video, figma','Studio collaborator for course trailers and brand refresh','Refer clients from Studio overflow',['studio','academy'],'creative, partner',4,45,-50],
                ['Rahul','Kapoor','Sequoia Surge','Principal','Mumbai','Early-stage VC investing in AI tooling','venture capital, gtm, fundraising','Intros to portfolio CTOs needing strategy advisory','Give technical diligence on AI dev-tools deals',['strategy','aiadoption'],'investor, network-hub',3,60,-75],
                ['Meera','Iyer','HDFC Bank','Chief Digital Officer','Mumbai','Runs digital transformation for retail bank','banking, ai governance, transformation, risk','Sponsor for AI adoption programme in BFSI','Bring global AI-in-banking benchmarks',['aiadoption','strategy'],'bfsi, cxo, sponsor',4,30,-35],
                ['Arjun','Sharma','IIT Madras','Professor, CSE','Chennai','Teaches software engineering & ML systems','ml systems, research, curriculum','Guest faculty + academic credibility for Academy certification','Industry projects for his students',['academy'],'academia, faculty',3,60,-20],
                ['Sneha','Kulkarni','ThoughtWorks','Principal Consultant','Pune','Engineering excellence & DORA assessments','dora metrics, agile, coaching, assessments','Co-deliver Excellence assessments; referral partner','Co-author whitepaper on AI-SDLC metrics',['excellence','aisdlc'],'consulting, partner',4,30,-5],
                ['Karan','Malhotra','Zeta','CTO','Bengaluru','CTO of banking-tech scale-up','architecture, scaling, hiring, ai platform','Potential Strategy Consulting client — board-level AI roadmap','Advisory on AI platform choices',['strategy','aisdlc'],'cto, prospect',3,30,-40],
                ['Divya','Menon','YourStory','Senior Editor','Bengaluru','Covers enterprise tech & AI','journalism, storytelling, events','Feature stories, speaking slots at TechSparks','Expert quotes on AI adoption',['aiadoption','studio'],'media, pr',3,45,-15],
                ['Rohit','Verma','NASSCOM','Program Lead, FutureSkills','Delhi','Runs national skilling programmes','skilling, policy, partnerships, certification','Academy accreditation & FutureSkills listing','Content partner for AI curriculum',['academy','aiadoption'],'policy, partnership',3,60,-90],
                ['Neha','Gupta','Atlassian','Engineering Manager','Bengaluru','Leads developer productivity team','developer productivity, devex, metrics, jira','Beta user for Excellence toolkit; meetup host','Mentorship for her senior engineers',['excellence','academy'],'devex, champion',4,30,-8],
                ['Sameer','Joshi','Joshi Ventures','Founder','Hyderabad','Serial founder, angel investor','product, startups, angel investing','Intros to founders needing fractional CTO / strategy','Tech due diligence on his angel bets',['strategy','studio'],'founder, angel',2,90,-130],
            ];
            $ids = [];
            foreach ($people as $i => $x) {
                [$fn,$ln,$org,$role,$city,$what,$exp,$help,$ihelp,$pils,$tags,$str,$cad,$lastDays] = $x;
                $id = Contacts::save([
                    'first_name' => $fn, 'last_name' => $ln, 'org_name' => $org, 'role' => $role, 'city' => $city,
                    'email' => strtolower($fn . '.' . $ln) . '@example.com', 'phone' => '+91 98' . str_pad((string)(45000000 + $i * 1234567 % 9999999), 8, '0', STR_PAD_LEFT),
                    'linkedin' => 'https://www.linkedin.com/in/' . strtolower($fn . '-' . $ln), 'how_met' => ['Conference','Ex-colleague','Mutual friend','LinkedIn','Client project','Alumni network'][$i % 6],
                    'what_they_do' => $what, 'expertise' => $exp, 'how_they_help' => $help, 'how_i_help' => $ihelp,
                    'strength' => $str, 'cadence_days' => $cad, 'tags' => $tags, 'pillars' => array_map(fn($s) => $p[$s], $pils),
                    'birthday' => $i === 2 ? date('1990-m-d', strtotime('+1 day')) : ($i === 6 ? date('1988-m-d') : null),
                ]);
                DB::q('UPDATE contacts SET is_demo = 1, last_contacted_at = ? WHERE id = ?', [date('Y-m-d H:i:s', strtotime("$lastDays days")), $id]);
                $ids[] = $id;
            }
            [$ananya,$vikram,$priya,$rahul,$meera,$arjun,$sneha,$karan,$divya,$rohit,$neha,$sameer] = $ids;
            DB::q('UPDATE contacts SET referred_by_id = ? WHERE id IN (?, ?)', [$rahul, $karan, $sameer]);
            DB::q('UPDATE contacts SET referred_by_id = ? WHERE id = ?', [$sneha, $neha]);
            DB::q('UPDATE contacts SET referred_by_id = ? WHERE id = ?', [$ananya, $arjun]);

            $now = time();
            $dt = fn($d, $h = 11) => date('Y-m-d H:i:s', strtotime(date('Y-m-d', $now + $d * 86400) . " $h:00"));
            $types = array_keys(interaction_types());
            $convos = [
                [$vikram,'meeting',-12,'Walked through AI-SDLC pilot scope for payments team','Agreed to 6-week pilot with 2 squads',1,'aisdlc'],
                [$vikram,'call',-40,'Intro call about AI code review','Interested; wants metrics baseline first',1,'aisdlc'],
                [$ananya,'meeting',-3,'Coffee at Infosys campus — corporate AI literacy cohort','Needs proposal for 60 managers by month end',1,'academy'],
                [$meera,'call',-35,'Discussed AI governance gaps in retail banking','Wants a 2-day CXO workshop',1,'aiadoption'],
                [$sneha,'whatsapp',-5,'Co-delivery model for Excellence assessments','Revenue share 70/30 proposed',0,'excellence'],
                [$priya,'email',-50,'Brief for Academy course trailer','Sent moodboards',1,'studio'],
                [$karan,'linkedin',-40,'Congratulated on Series C; asked about AI platform roadmap','Open to a chat in Jan',0,'strategy'],
                [$divya,'call',-15,'Pitched story: Indian enterprises & AI-SDLC','Needs 2 customer quotes',1,'aiadoption'],
                [$neha,'meeting',-8,'DevEx meetup planning','Hosting at Atlassian office, 80 seats',1,'excellence'],
                [$arjun,'call',-20,'Guest lecture series for Academy','Agreed to 3 sessions in Feb',1,'academy'],
                [$rahul,'meeting',-75,'Portfolio intro programme','Will share list of 5 CTOs',0,'strategy'],
                [$rohit,'email',-90,'FutureSkills accreditation process','Sent forms; awaiting docs from us',-1,'academy'],
            ];
            foreach ($convos as [$cid,$type,$d,$sum,$out,$sent,$pil]) {
                DB::insert('interactions', ['contact_id' => $cid, 'type' => $type, 'occurred_at' => $dt($d, 15), 'summary' => $sum, 'outcome' => $out, 'sentiment' => $sent, 'pillar_id' => $p[$pil]]);
            }
            for ($k = 0; $k < 18; $k++) {
                $cid = $ids[$k % count($ids)];
                DB::insert('interactions', ['contact_id' => $cid, 'type' => $types[$k % count($types)], 'occurred_at' => $dt(-($k * 4 + 2), 10 + $k % 8), 'summary' => 'Catch-up and updates', 'sentiment' => 0]);
            }
            $cm = [
                [$ananya,'me','Send corporate AI cohort proposal (60 managers)',2],[$ananya,'them','Share L&D budget calendar',5],
                [$vikram,'me','Share pilot success metrics template',-1],[$vikram,'them','Nominate 2 pilot squads',0],
                [$meera,'me','Draft CXO workshop agenda',1],[$sneha,'them','Send revenue-share draft',3],
                [$divya,'me','Get 2 customer quotes for story',4],[$rahul,'them','Share list of 5 portfolio CTOs',-10],
                [$rohit,'me','Submit accreditation documents',-6],[$neha,'me','Confirm meetup speakers',6],
            ];
            foreach ($cm as [$cid,$own,$t,$d]) DB::insert('commitments', ['contact_id' => $cid, 'owner' => $own, 'title' => $t, 'due_date' => date('Y-m-d', $now + $d * 86400)]);
            $fu = [
                [$vikram,'meeting','Pilot kick-off with squads',0,16,'Zoom','Introduce tooling, agree baseline metrics, set weekly cadence','Bring DORA baseline sheet'],
                [$ananya,'meeting','Proposal walkthrough',2,11,'Infosys EC, Bengaluru','Walk through cohort design, pricing, outcomes','Print 2 copies; case studies'],
                [$meera,'call','Workshop dates & attendees',1,17,'Phone','Lock dates and CXO list',''],
                [$rohit,'followup','Chase accreditation status',-2,10,'','Check what is pending from NASSCOM side',''],
                [$karan,'meeting','AI platform roadmap chat',9,12,'Zeta HQ','Understand pain points; position Strategy advisory','Read Series C coverage'],
                [$arjun,'call','Finalise guest lecture topics',5,15,'Google Meet','3 topics, dates in Feb',''],
                [$neha,'meeting','DevEx meetup dry-run',13,18,'Atlassian Bengaluru','Run-of-show, AV check',''],
            ];
            foreach ($fu as [$cid,$k,$t,$d,$h,$loc,$ag,$prep]) DB::insert('followups', ['contact_id' => $cid, 'kind' => $k, 'title' => $t, 'scheduled_at' => $dt($d, $h), 'location' => $loc, 'agenda' => $ag, 'prep_notes' => $prep ?: null]);
            $sh = [[$vikram,'to_them','AI-SDLC pilot playbook PDF','https://aisdlc.thefinalleap.top'],[$ananya,'to_them','Academy brochure 2027','https://academy.thefinalleap.top'],
                   [$meera,'to_them','Gartner note on AI governance',null],[$rahul,'from_them','Portfolio CTO list',null],[$sneha,'from_them','DORA assessment template',null],[$divya,'to_them','Customer quote deck',null]];
            foreach ($sh as [$cid,$dir,$t,$u]) DB::insert('share_items', ['contact_id' => $cid, 'direction' => $dir, 'title' => $t, 'url' => $u]);
            $rf = [[$rahul,$karan,null,'Strategy advisory for Zeta','strategy','met'],[$rahul,$sameer,null,'Founder network','strategy','converted'],
                   [$sneha,$neha,null,'DevEx champion at Atlassian','excellence','converted'],[$ananya,$arjun,null,'Academic faculty','academy','met'],
                   [$meera,null,'Head of AI, HDFC Life','AI adoption in insurance','aiadoption','requested'],[$vikram,null,'CTO, Cred','AI-SDLC pilot #2','aisdlc','made'],
                   [$divya,null,'Event head, TechSparks','Speaking slot','aiadoption','stalled']];
            foreach ($rf as [$a,$b,$nm,$pur,$pil,$st]) DB::insert('referrals', ['referrer_id' => $a, 'referred_id' => $b, 'referred_name' => $nm, 'purpose' => $pur, 'pillar_id' => $p[$pil], 'status' => $st]);
            $op = [
                ['Infosys corporate AI literacy cohort','training','academy',$ananya,'Infosys',1800000,60,'proposal','Send proposal',2],
                ['Razorpay AI-SDLC pilot','consulting','aisdlc',$vikram,'Razorpay',1200000,70,'discussing','Kick-off with squads',0],
                ['HDFC CXO AI adoption workshop','training','aiadoption',$meera,'HDFC Bank',900000,50,'discussing','Lock dates',1],
                ['Zeta AI roadmap advisory','consulting','strategy',$karan,'Zeta',2500000,25,'contacted','Roadmap chat',9],
                ['ThoughtWorks co-delivery partnership','partnership','excellence',$sneha,'ThoughtWorks',3000000,40,'proposal','Review revenue-share draft',3],
                ['TechSparks keynote','speaking','aiadoption',$divya,'YourStory',0,30,'identified','Pitch talk abstract',null],
                ['IIT-M guest faculty series','faculty','academy',$arjun,'IIT Madras',150000,90,'won',null,null],
                ['FutureSkills accreditation','partnership','academy',$rohit,'NASSCOM',0,40,'contacted','Submit documents',-6],
                ['Course trailer production','project','studio',$priya,null,250000,80,'won',null,null],
                ['Fractional CTO for portfolio co.','consulting','strategy',$sameer,null,1500000,15,'identified','Ask Sameer for shortlist',null],
                ['Atlassian DevEx toolkit beta','project','excellence',$neha,'Atlassian',0,60,'discussing','Share toolkit',6],
                ['Bank X AI pilot (lost to Big4)','consulting','aiadoption',$meera,'HDFC Bank',800000,0,'lost',null,null],
            ];
            $oppIds = [];
            foreach ($op as [$t,$ty,$pil,$src,$org,$val,$prob,$st,$ns,$nsd]) {
                $oppIds[] = DB::insert('opportunities', ['title' => $t, 'type' => $ty, 'pillar_id' => $p[$pil], 'source_contact_id' => $src, 'org_id' => $org ? Contacts::orgId($org) : null,
                    'value' => $val, 'probability' => $prob, 'stage' => $st, 'next_step' => $ns, 'next_step_date' => $nsd === null ? null : date('Y-m-d', $now + $nsd * 86400), 'is_demo' => 1]);
            }
            $pr = [['Academy 2027 launch','academy','active','Cohort-based AI engineering programmes with certification',[$arjun => 'Guest faculty', $priya => 'Trailer & brand', $rohit => 'Accreditation']],
                   ['AI-SDLC pilot programme','aisdlc','active','Run 3 enterprise pilots and publish case studies',[$vikram => 'Pilot sponsor', $sneha => 'Co-delivery', $neha => 'Beta user']],
                   ['BFSI AI adoption playbook','aiadoption','idea','Playbook + CXO roundtable series for banks',[$meera => 'Anchor sponsor', $divya => 'Media partner']]];
            foreach ($pr as [$t,$pil,$st,$desc,$mem]) {
                $pid = DB::insert('projects', ['title' => $t, 'pillar_id' => $p[$pil], 'status' => $st, 'description' => $desc, 'start_date' => date('Y-m-d', $now - 20 * 86400), 'is_demo' => 1]);
                foreach ($mem as $cid => $role) DB::insert('project_contacts', ['project_id' => $pid, 'contact_id' => $cid, 'role' => $role]);
            }
            $as = [['academy','3 guest faculty for AI engineering cohort','Practitioners who can teach AI-assisted coding, evals, MLOps','ai, ml, faculty, coding, training',14],
                   ['aisdlc','2 more enterprise pilot sites','Engineering orgs 100+ devs willing to run a 6-week pilot','engineering, platform, devex, pilot',30],
                   ['aiadoption','Case study from a regulated industry','Bank / insurer willing to be quoted','banking, bfsi, governance, risk',5],
                   ['strategy','Board-level intros to Series B+ CTOs','Founders/VCs who can introduce us','vc, investor, founder, cto',45],
                   ['studio','Motion designer for course trailers','Freelancer with edtech reel','motion, video, design, branding',20]];
            foreach ($as as [$pil,$t,$det,$kw,$d]) DB::insert('asks', ['pillar_id' => $p[$pil], 'title' => $t, 'details' => $det, 'keywords' => $kw, 'needed_by' => date('Y-m-d', $now + $d * 86400), 'is_demo' => 1]);
        });
    }

    public static function clear(): void
    {
        DB::tx(function () {
            DB::q('DELETE FROM opportunities WHERE is_demo = 1');
            DB::q('DELETE FROM projects WHERE is_demo = 1');
            DB::q('DELETE FROM asks WHERE is_demo = 1');
            DB::q('UPDATE contacts SET referred_by_id = NULL WHERE is_demo = 1');
            DB::q('DELETE FROM contacts WHERE is_demo = 1');
            DB::q('DELETE o FROM organisations o LEFT JOIN contacts c ON c.org_id = o.id LEFT JOIN opportunities op ON op.org_id = o.id WHERE c.id IS NULL AND op.id IS NULL');
            DB::q('DELETE t FROM tags t LEFT JOIN contact_tags ct ON ct.tag_id = t.id WHERE ct.tag_id IS NULL');
        });
    }
}
