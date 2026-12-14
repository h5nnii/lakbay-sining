<?php
/**
 * Munimuni — Lakbay Sining's chat companion — FAQ knowledge base
 *
 * "Muni-muni" is Filipino for quiet reflection — pausing to ponder and wonder.
 * Munimuni's voice: warm, gently reflective and helpful; it invites visitors
 * to slow down and muni-muni over the art of San Juan, Batangas.
 *
 * Each topic has:
 *   keywords  English + Filipino words/phrases that point to the topic.
 *             A trailing * matches word beginnings ("regist*" = register,
 *             registration, registered…). Multi-word phrases score higher.
 *   en / fil  The answer in English and Filipino. **bold** and line breaks
 *             are supported; lines starting with "• " show as a list.
 *   links     Buttons shown under the answer: [label_en, label_fil, path]
 *             (path is relative to the site root).
 *   live      Optional: name of a live-data handler in public/chatbot.php
 *             that adds current info (upcoming events, counts, …).
 *   chips     Suggested follow-up questions (topic ids).
 *
 * To add a new FAQ: copy a block, give it a new id, and fill in the fields.
 * Questions the assistant could not answer are listed in
 * Admin → Website Analytics → "Chatbot Questions", so you can see what to add.
 */

return [

    /* ── Small talk ───────────────────────────────────────────── */
    'greeting' => [
        'keywords' => ['hi', 'hello', 'hey', 'good morning', 'good afternoon', 'good evening', 'kumusta', 'kamusta', 'magandang umaga', 'magandang hapon', 'magandang gabi', 'musta', 'helo', 'hai', 'yo'],
        'en'  => "Hello! 🌿 I'm **Munimuni**, your companion here at Lakbay Sining. *Muni-muni* means to pause and reflect — so take your time! I can help you explore artworks and artists, find events, or guide you as an artist. What's on your mind?",
        'fil' => "Kumusta! 🌿 Ako si **Munimuni**, ang iyong kasama dito sa Lakbay Sining. Ang *muni-muni* ay ang pagninilay at sandaling pagtigil — kaya dahan-dahan lang! Matutulungan kitang tumuklas ng mga likha at artist, maghanap ng events, o gabayan ka bilang artist. Ano ang nasa isip mo?",
        'chips' => ['surprise', 'about', 'events', 'register_artist'],
    ],
    'thanks' => [
        'keywords' => ['thank*', 'thanks', 'ty', 'tnx', 'salamat', 'maraming salamat', 'salamuch', 'appreciate'],
        'en'  => "You're welcome! 😊 It's always a joy to muni-muni with you. Anything else on your mind?",
        'fil' => "Walang anuman! 😊 Masaya akong makapagmuni-muni kasama ka. May iba pa bang nasa isip mo?",
        'chips' => ['surprise', 'events', 'gallery'],
    ],
    'bye' => [
        'keywords' => ['bye', 'goodbye', 'see you', 'paalam', 'sige na', 'ingat', 'babay'],
        'en'  => "Goodbye, and thank you for visiting Lakbay Sining! May the art you saw today stay with you for a while — come back anytime for another quiet moment of muni-muni. 🌿",
        'fil' => "Paalam, at salamat sa pagbisita sa Lakbay Sining! Nawa'y manatili sa iyong isip ang mga likhang nakita mo ngayon — bumalik ka anumang oras para muling magmuni-muni. 🌿",
    ],
    'help' => [
        'keywords' => ['help', 'menu', 'options', 'what can you do', 'what can i ask', 'tulong', 'tulungan', 'ano pwede itanong', 'ano ang kaya mo', 'paano ka gamitin', '~bot', 'assistant'],
        'en'  => "I'm **Munimuni**, your companion on this website. You can ask me things like:\n• What is Lakbay Sining?\n• What events are coming up?\n• How do I register as an artist?\n• How do I upload my artwork?\n• How can I contact or buy from an artist?\n• What is the Virtual Gallery?\nOr say **surprise me** and I'll show you an artwork to muni-muni on. You can type in English or Filipino. 🙂",
        'fil' => "Ako si **Munimuni**, ang iyong kasama sa website na ito. Pwede mo akong tanungin ng tulad nito:\n• Ano ang Lakbay Sining?\n• Ano ang mga paparating na event?\n• Paano mag-register bilang artist?\n• Paano mag-upload ng artwork?\n• Paano makipag-ugnayan o bumili sa artist?\n• Ano ang Virtual Gallery?\nO sabihin ang **surprise me** at magpapakita ako ng isang likhang pagmumuni-munian. Pwede kang mag-type sa English o Filipino. 🙂",
        'chips' => ['surprise', 'about', 'events', 'register_artist', 'upload', 'contact_artist'],
    ],
    'munimuni' => [
        'keywords' => ['munimuni', 'muni muni', 'muni', 'magmuni muni', 'what does munimuni mean', 'meaning of munimuni', 'your name', 'who are you', 'what are you', 'are you a bot', 'are you real', 'sino ka', 'ano ka', 'pangalan mo', 'ibig sabihin', 'kahulugan', 'tao ka ba', 'robot'],
        'en'  => "My name comes from the Filipino word **muni-muni** — to quietly reflect, ponder and wonder. 🌿 Art invites exactly that: to pause, look closer, and think about the story and feeling behind each piece.\nI'm an automated guide (not a person), here to help you explore Lakbay Sining — and hopefully spark a little muni-muni along the way.",
        'fil' => "Ang pangalan ko ay mula sa salitang **muni-muni** — ang tahimik na pagninilay, pag-iisip at pagtataka. 🌿 Iyan mismo ang inaanyaya ng sining: huminto, tumingin nang mas malapit, at pag-isipan ang kuwento at damdamin sa likod ng bawat likha.\nIsa akong automated na gabay (hindi tao), narito para tulungan kang tuklasin ang Lakbay Sining — at sana'y makapagbigay ng kaunting muni-muni sa iyong paglalakbay.",
        'chips' => ['surprise', 'gallery', 'help'],
    ],
    'surprise' => [
        'keywords' => ['surprise me', 'surprise', 'random', 'random artwork', 'recommend', 'recommendation', 'suggest', 'suggest an artwork', 'show me an artwork', 'show me art', 'any artwork', 'something to see', 'inspire me', 'inspiration', 'reflect', 'muni of the day', 'irekomenda', 'rekomenda', 'magpakita', 'ipakita mo', 'ipakita', 'kahit ano', 'sorpresa', 'pagnilayan', 'magnilay', 'inspirasyon'],
        'en'  => "Here's a piece to muni-muni on: 🌿",
        'fil' => "Narito ang isang likhang pagmumuni-munian: 🌿",
        'live'  => 'random_artwork',
        'chips' => ['surprise', 'gallery', 'contact_artist'],
    ],

    /* ── About the platform ───────────────────────────────────── */
    'about' => [
        'keywords' => ['what is lakbay sining', '~about', 'this website', 'this site', 'platform', 'purpose', 'mission', 'lakbay sining', 'cultural preservation', 'ano ang lakbay sining', 'tungkol', 'para saan', 'layunin', 'ano ito', 'ano to', 'what is this'],
        'en'  => "**Lakbay Sining** is a web-based cultural preservation platform for **San Juan, Batangas**. It showcases the artworks and stories of local artists, keeps a cultural archive, and shares the town's art events — so our heritage is preserved and celebrated online, for everyone, for free.",
        'fil' => "Ang **Lakbay Sining** ay isang web-based na plataporma para sa pagpapanatili ng kultura ng **San Juan, Batangas**. Ipinapakita nito ang mga likha at kuwento ng mga lokal na artist, nag-iingat ng cultural archive, at nagbabahagi ng mga art event ng bayan — para mapanatili at maipagdiwang ang ating pamana online, para sa lahat, nang libre.",
        'live'  => 'stats',
        'links' => [['Discover Artworks', 'Tumuklas ng Artworks', 'public/discover.php'], ['Meet the Artists', 'Kilalanin ang mga Artist', 'public/artists.php']],
        'chips' => ['gallery', 'events', 'register_artist'],
    ],
    'free' => [
        'keywords' => ['~free', 'cost', 'fee', 'pay', 'payment', 'charge', 'subscription', 'libre', 'bayad', 'may bayad', 'magbabayad', 'walang bayad', 'is it free'],
        'en'  => "Yes — Lakbay Sining is **completely free**. Visitors can browse artworks, the Virtual Gallery, artists and events without an account, and artists can register and showcase their work at no cost.",
        'fil' => "Oo — **libre** ang Lakbay Sining. Pwedeng mag-browse ng artworks, Virtual Gallery, mga artist at events kahit walang account, at libre ring mag-register at magpakita ng likha ang mga artist.",
        'chips' => ['register_artist', 'gallery'],
    ],
    'location' => [
        'keywords' => ['~where', 'location', 'located', '~address', '~san juan', '~batangas', '~saan', 'lokasyon', '~nasaan', 'saan ito', 'saan kayo'],
        'en'  => "Lakbay Sining celebrates the artists and culture of **San Juan, Batangas, Philippines** — a coastal town in Batangas province. The platform itself is online, so you can explore it from anywhere. Event venues are listed on each event's page.",
        'fil' => "Ipinagdiriwang ng Lakbay Sining ang mga artist at kultura ng **San Juan, Batangas** — isang bayang tabing-dagat sa lalawigan ng Batangas. Online ang plataporma kaya mabubuksan mo ito kahit saan. Nakalista ang lugar ng bawat event sa pahina nito.",
        'links' => [['See Events', 'Tingnan ang Events', 'public/events.php']],
        'chips' => ['events', 'contact_us'],
    ],
    'who_made' => [
        'keywords' => ['made', 'created', 'gumawa', 'who made this', 'who made', 'who created', 'who built', 'developer', 'developers', 'capstone', 'creator', 'sino gumawa', 'sino ang gumawa', 'gumawa nito', 'thesis'],
        'en'  => "Lakbay Sining was created as a **capstone project for cultural heritage preservation**, built to give the artists of San Juan, Batangas a digital home for their work.",
        'fil' => "Ang Lakbay Sining ay ginawa bilang isang **capstone project para sa pagpapanatili ng kultural na pamana**, upang bigyan ng digital na tahanan ang mga likha ng mga artist ng San Juan, Batangas.",
        'chips' => ['about', 'contact_us'],
    ],

    /* ── Visitors: exploring ──────────────────────────────────── */
    'gallery' => [
        'keywords' => ['virtual gallery', 'gallery', 'art walk', '~walk', 'companion', '~character', 'museum', '3d', '~music', 'galeri', 'galerya', 'maglakad', 'kasama'],
        'en'  => "The **Virtual Gallery** is an online art walk. 🖼️\n• Pick a companion character (or browse without one).\n• Use the arrows or swipe to walk past each artwork.\n• Tap a painting to see its full details, story and artist.\n• Background music can be played from the player in the corner.\nYou can also switch the artwork details between English and Filipino.",
        'fil' => "Ang **Virtual Gallery** ay isang online na art walk. 🖼️\n• Pumili ng kasamang karakter (o mag-browse nang wala).\n• Gamitin ang mga arrow o mag-swipe para maglakad sa bawat artwork.\n• I-tap ang painting para makita ang buong detalye, kuwento at artist.\n• May background music na mapapatugtog sa player sa gilid.\nMaaari ring ilipat ang detalye ng artwork sa English o Filipino.",
        'links' => [['Open Virtual Gallery', 'Buksan ang Virtual Gallery', 'public/gallery.php']],
        'chips' => ['discover', 'contact_artist'],
    ],
    'discover' => [
        'keywords' => ['discover', 'browse', '~search', 'find artwork', 'look for', 'filter', 'categor*', '~medium', '~paintings', '~sculpture', '~photography', '~artworks', 'artwork list', 'hanap*', 'maghanap', '~mga artwork', '~likha'],
        'en'  => "On **Discover** you can browse every published artwork and filter by **category**, **medium**, or sort them. You can also search by title, artist name or tags using the search bar at the top of the site. Tip: you can type an artwork or artist name here and I'll look it up for you — or say **surprise me**!",
        'fil' => "Sa **Discover** makikita mo ang lahat ng nai-publish na artwork at maaaring i-filter ayon sa **kategorya**, **medium**, o ayusin ang pagkakasunod. Maaari ka ring maghanap ayon sa pamagat, pangalan ng artist o tags gamit ang search bar sa itaas. Tip: i-type mo dito ang pangalan ng artwork o artist at hahanapin ko para sa iyo — o sabihin ang **surprise me**!",
        'links' => [['Discover Artworks', 'Tumuklas ng Artworks', 'public/discover.php'], ['Search', 'Maghanap', 'public/search.php']],
        'chips' => ['gallery', 'artist_of_month'],
    ],
    'artists_list' => [
        'keywords' => ['artists', 'local artists', 'list of artists', 'meet the artists', 'painters', 'mga artist', 'pintor', 'manlilikha'],
        'en'  => "You can meet all verified local artists on the **Artists** page — each profile shows their biography, specialization, artworks and ways to contact them.",
        'fil' => "Makikilala mo ang lahat ng verified na lokal na artist sa pahinang **Artists** — makikita sa bawat profile ang kanilang talambuhay, espesyalisasyon, mga likha at paraan para makausap sila.",
        'links' => [['Meet the Artists', 'Kilalanin ang mga Artist', 'public/artists.php']],
        'chips' => ['artist_of_month', 'contact_artist'],
    ],
    'contact_artist' => [
        'keywords' => ['contact artist', 'contact the artist', 'message the artist', 'buy', 'purchase', 'sell', 'for sale', 'price', 'how much', 'commission', '~order', 'bili', 'bilhin', 'bumili', 'magkano', 'presyo', 'benta', 'binebenta', 'kontakin', 'kausapin ang artist', 'mag order', 'inquire', 'inquiry'],
        'en'  => "Lakbay Sining doesn't sell artworks directly — you deal **with the artist**. Open any artwork's page and use the **Contact the Artist** buttons (Email/Gmail, text or call, Messenger or Facebook, depending on what the artist shared). A ready-made inquiry message with the artwork link is prepared for you. 💬",
        'fil' => "Hindi direktang nagbebenta ang Lakbay Sining — **sa artist mismo** ka makikipag-usap. Buksan ang pahina ng artwork at gamitin ang mga button na **Contact the Artist** (Email/Gmail, text o tawag, Messenger o Facebook, depende sa ibinigay ng artist). May nakahanda nang mensahe ng pagtatanong kasama ang link ng artwork. 💬",
        'links' => [['Browse Artworks', 'Mag-browse ng Artworks', 'public/discover.php']],
        'chips' => ['artists_list', 'coa'],
    ],
    'events' => [
        'keywords' => ['event*', 'events', 'event', 'exhibit*', 'upcoming', 'schedule', 'activities', 'activity', 'festival', 'what is happening', 'kaganapan', 'aktibidad', 'pista', 'paparating', 'kailan ang', 'eksibit'],
        'en'  => "Here's what's happening at Lakbay Sining:",
        'fil' => "Narito ang mga kaganapan sa Lakbay Sining:",
        'live'  => 'events',
        'links' => [['All Events', 'Lahat ng Events', 'public/events.php']],
        'chips' => ['join_event', 'experience'],
    ],
    'join_event' => [
        'keywords' => ['join event', 'join an event', 'participate', 'register for event', 'register for an event', 'attend', 'be part of', 'sumali sa event', 'makilahok', 'pumunta sa event', 'dumalo'],
        'en'  => "**Visitors** are welcome to attend public events — the date, time and venue are on each event's page.\n**Artists** who want to take part can register for an event inside the **Artist Portal → Events**. Not an artist yet? Register first, then join once your account is verified.",
        'fil' => "**Mga bisita** — malugod kayong inaanyayahan sa mga pampublikong event; nasa pahina ng bawat event ang petsa, oras at lugar.\n**Mga artist** na gustong sumali ay maaaring mag-register sa event sa loob ng **Artist Portal → Events**. Hindi pa artist? Mag-register muna, at sumali kapag na-verify na ang account mo.",
        'links' => [['See Events', 'Tingnan ang Events', 'public/events.php'], ['Join as Artist', 'Sumali bilang Artist', 'register.php']],
        'chips' => ['events', 'register_artist'],
    ],
    'experience' => [
        'keywords' => ['share experience', 'my experience', 'visitor experience', 'experiences', 'photos from event', 'post photos', 'upload photos', 'testimonial', '~review', 'karanasan', 'ibahagi', 'kwento ko', 'mga litrato'],
        'en'  => "Went to one of our events? You can **share your experience** — open the event's page, scroll to **Share Your Experience**, and add your story and photos. No account needed; it appears after a quick review by the team. 📸",
        'fil' => "Nakapunta ka sa isa sa aming mga event? Maaari mong **ibahagi ang iyong karanasan** — buksan ang pahina ng event, pumunta sa **Share Your Experience**, at ilagay ang iyong kuwento at mga larawan. Hindi kailangan ng account; lalabas ito pagkatapos ng maikling pagsusuri. 📸",
        'links' => [['Go to Events', 'Pumunta sa Events', 'public/events.php']],
        'chips' => ['events'],
    ],
    'news' => [
        'keywords' => ['news', 'announcement*', 'updates', '~latest', 'balita', 'anunsyo', 'patalastas', '~bago'],
        'en'  => "Here are the latest announcements:",
        'fil' => "Narito ang pinakabagong mga anunsyo:",
        'live'  => 'news',
        'links' => [['All News', 'Lahat ng Balita', 'public/announcements.php']],
        'chips' => ['events'],
    ],
    'artist_of_month' => [
        'keywords' => ['artist of the month', 'featured artist', 'spotlight', 'best artist', 'top artist', 'artista ng buwan', 'tampok na artist'],
        'en'  => "The **Artist of the Month** is chosen by the Lakbay Sining team to spotlight a local artist.",
        'fil' => "Ang **Artist of the Month** ay pinipili ng Lakbay Sining team upang itampok ang isang lokal na artist.",
        'live'  => 'artist_of_month',
        'chips' => ['artists_list', 'featured_artwork'],
    ],
    'featured_artwork' => [
        'keywords' => ['featured artwork', 'artwork of the month', '~featured', 'best artwork', 'popular artwork', 'most viewed', 'tampok na likha', 'sikat'],
        'en'  => "Featured artworks are selected by the team and shown on the homepage.",
        'fil' => "Ang mga tampok na artwork ay pinipili ng team at ipinapakita sa homepage.",
        'live'  => 'featured',
        'links' => [['Discover Artworks', 'Tumuklas ng Artworks', 'public/discover.php']],
        'chips' => ['artist_of_month', 'gallery'],
    ],
    'stats' => [
        'keywords' => ['how many', 'number of artists', 'number of artworks', '~total', '~count', 'statistics', 'stats', 'ilan', 'ilang artist', 'ilang artwork', 'bilang'],
        'en'  => "Here's Lakbay Sining at a glance:",
        'fil' => "Narito ang Lakbay Sining sa madaling sulyap:",
        'live'  => 'stats',
        'chips' => ['artists_list', 'discover'],
    ],
    'qr' => [
        'keywords' => ['qr', 'qr code', 'scan', 'scanned', '~label', 'i-scan', 'iscan', 'nag scan'],
        'en'  => "At exhibits, artworks have a **QR code label**. Point your phone camera at it and tap the link — it opens that artwork's page with its story and artist. No app needed! 📱",
        'fil' => "Sa mga eksibit, may **QR code label** ang mga artwork. Itapat ang camera ng phone mo at i-tap ang lalabas na link — bubuksan nito ang pahina ng artwork kasama ang kuwento at artist nito. Hindi kailangan ng app! 📱",
        'chips' => ['coa', 'gallery'],
    ],
    'coa' => [
        'keywords' => ['certificate', 'authenticity', 'coa', 'ls-sja', 'authentic', '~original', 'genuine', 'fake', 'verify artwork', '~proof', 'sertipiko', 'totoo ba', 'tunay', 'peke', 'orihinal'],
        'en'  => "Artworks on Lakbay Sining can have an **authenticity record** with a unique code like **LS-SJA-0001**, and artists may provide a **Certificate of Authenticity (COA)**. The authenticity details are shown on the artwork's page, so you can check that a piece is registered on the platform.",
        'fil' => "Ang mga artwork sa Lakbay Sining ay maaaring may **authenticity record** na may natatanging code tulad ng **LS-SJA-0001**, at maaaring magbigay ang artist ng **Certificate of Authenticity (COA)**. Nakikita ang mga detalye nito sa pahina ng artwork para masiguro mong nakarehistro ito sa plataporma.",
        'chips' => ['contact_artist', 'qr'],
    ],

    /* ── Artists ──────────────────────────────────────────────── */
    'register_artist' => [
        'keywords' => ['regist*', 'register', 'registration', 'sign up', 'signup', 'join as artist', 'become an artist', 'create account', 'create an account', '~apply', '~application', '~join', 'mag register', 'magregister', 'magparehistro', 'pagpaparehistro', 'sumali', 'maging artist', 'gumawa ng account', 'mag sign up'],
        'en'  => "Joining as an artist is free! Here's how:\n• Go to **Join as Artist** (Register).\n• Fill in your name, email, phone, specialization and a short biography.\n• Upload a few **portfolio samples** of your work.\n• Verify your email, then wait for the team to **review and verify** your application.\nOnce approved, you can log in to the **Artist Portal** and start uploading artworks. 🎨",
        'fil' => "Libre ang pagsali bilang artist! Ganito ang gagawin:\n• Pumunta sa **Join as Artist** (Register).\n• Ilagay ang iyong pangalan, email, phone, espesyalisasyon at maikling talambuhay.\n• Mag-upload ng ilang **portfolio sample** ng iyong mga likha.\n• I-verify ang iyong email, at hintayin ang team na **suriin at i-verify** ang application mo.\nKapag naaprubahan, maaari ka nang mag-login sa **Artist Portal** at mag-upload ng artworks. 🎨",
        'links' => [['Join as Artist', 'Sumali bilang Artist', 'register.php'], ['Artist Login', 'Artist Login', 'artist-login.php']],
        'chips' => ['verification', 'upload', 'requirements'],
    ],
    'requirements' => [
        'keywords' => ['requirement*', 'what do i need', 'needed', 'documents', 'portfolio', 'qualif*', 'eligible', 'who can join', 'kailangan', 'kailangang', 'pwede ba ako', 'sino pwede'],
        'en'  => "To register you'll need:\n• A valid **email address** (you'll verify it) and phone number\n• Your **specialization** (e.g. painting, sculpture, photography)\n• A short **biography**\n• A few **portfolio images** of your work\nThe platform is for artists of **San Juan, Batangas** and its community.",
        'fil' => "Para mag-register, kailangan mo ng:\n• Valid na **email address** (ive-verify mo ito) at phone number\n• Iyong **espesyalisasyon** (hal. painting, sculpture, photography)\n• Maikling **talambuhay**\n• Ilang **portfolio image** ng iyong mga likha\nAng plataporma ay para sa mga artist ng **San Juan, Batangas** at ng komunidad nito.",
        'links' => [['Join as Artist', 'Sumali bilang Artist', 'register.php']],
        'chips' => ['register_artist', 'verification'],
    ],
    'verification' => [
        'keywords' => ['verif*', 'pending', 'approval', 'approved', 'how long', '~waiting', '~status', 'not yet approved', 'account status', 'gaano katagal', 'naaprubahan', 'hinihintay', 'aprub*', 'kailan maaprubahan'],
        'en'  => "After you register, the Lakbay Sining team **reviews your application** and portfolio. While it's pending you can log in and see your status. Once you're **verified**, the full Artist Portal opens and you can upload artworks. If something is missing, the team may reject the application with a reason so you can fix it.",
        'fil' => "Pagkatapos mong mag-register, **susuriin ng team** ang iyong application at portfolio. Habang pending, maaari kang mag-login para makita ang status. Kapag **verified** ka na, bubukas ang buong Artist Portal at makakapag-upload ka na ng artworks. Kung may kulang, maaaring i-reject ito ng team kasama ang dahilan para maayos mo.",
        'links' => [['Artist Login', 'Artist Login', 'artist-login.php']],
        'chips' => ['upload', 'contact_us'],
    ],
    'login' => [
        'keywords' => ['login', 'log in', 'sign in', 'signin', 'artist portal', 'my account', 'dashboard', 'mag login', 'maglogin', 'pumasok'],
        'en'  => "Artists log in through **Artist Login** using their registered email and password, which opens the **Artist Portal** (dashboard, portfolio, uploads, events and profile).",
        'fil' => "Ang mga artist ay nagla-login sa **Artist Login** gamit ang nakarehistrong email at password, at bubukas ang **Artist Portal** (dashboard, portfolio, uploads, events at profile).",
        'links' => [['Artist Login', 'Artist Login', 'artist-login.php']],
        'chips' => ['forgot_password', 'register_artist'],
    ],
    'forgot_password' => [
        'keywords' => ['forgot password', 'forgot my password', 'reset password', 'change password', 'cant login', "can't log in", 'cannot login', 'locked out', 'password', 'nakalimutan', 'nakalimutan ko', 'hindi makapag login', 'di makalogin'],
        'en'  => "No problem! On the **Artist Login** page, click **Forgot Password**, enter your registered email, and follow the reset link sent to you. Check your spam folder if you don't see it.",
        'fil' => "Walang problema! Sa pahinang **Artist Login**, i-click ang **Forgot Password**, ilagay ang nakarehistrong email, at sundan ang reset link na ipapadala sa iyo. Tingnan ang spam folder kung hindi mo makita.",
        'links' => [['Reset Password', 'I-reset ang Password', 'artist-forgot-password.php']],
        'chips' => ['login', 'contact_us'],
    ],
    'upload' => [
        'keywords' => ['upload', 'submit artwork', 'submit my artwork', 'post my artwork', 'add artwork', 'add my artwork', 'publish', 'share my art', 'mag upload', 'magupload', 'i upload', 'ipost', 'i-post', 'ilagay ang artwork', 'ipakita ang likha'],
        'en'  => "Verified artists can upload from the **Artist Portal → Upload Artwork**:\n• Add a clear photo, title, category, medium, size and year.\n• Tell the **story behind it** and its cultural significance — visitors love this!\n• Submit — it goes to **Pending** while the team reviews it.\nOnce **approved**, it appears on Discover, the Virtual Gallery and your profile. Visitors without an artist account can't upload, but anyone can share event photos through **Share Your Experience**.",
        'fil' => "Ang mga verified na artist ay makakapag-upload sa **Artist Portal → Upload Artwork**:\n• Maglagay ng malinaw na larawan, pamagat, kategorya, medium, sukat at taon.\n• Isulat ang **kuwento sa likod nito** at kahalagahang kultural — gustong-gusto ito ng mga bisita!\n• I-submit — magiging **Pending** ito habang sinusuri ng team.\nKapag **naaprubahan**, lalabas ito sa Discover, Virtual Gallery at sa iyong profile. Hindi makakapag-upload ang walang artist account, pero kahit sino ay pwedeng magbahagi ng litrato ng event sa **Share Your Experience**.",
        'links' => [['Artist Login', 'Artist Login', 'artist-login.php']],
        'chips' => ['rejected', 'edit_artwork', 'coa'],
    ],
    'rejected' => [
        'keywords' => ['rejected', 'reject*', 'not approved', 'declined', 'denied', 'resubmit', 'why was my artwork', 'na reject', 'nireject', 'hindi naaprubahan', 'tinanggihan', 'ulitin'],
        'en'  => "If an artwork is **rejected**, you'll get a notification with the **reason**. You can also see it on the artwork's page in your portfolio. Just open it, click **Edit**, fix what's needed and save — it's **resubmitted** for review automatically, and the team will see it's a resubmission.",
        'fil' => "Kapag **na-reject** ang artwork, makakatanggap ka ng notification kasama ang **dahilan**. Makikita mo rin ito sa pahina ng artwork sa iyong portfolio. Buksan lang ito, i-click ang **Edit**, ayusin ang kailangan at i-save — awtomatiko itong **ire-resubmit** para suriin muli, at makikita ng team na resubmission ito.",
        'links' => [['Artist Login', 'Artist Login', 'artist-login.php']],
        'chips' => ['upload', 'contact_us'],
    ],
    'edit_artwork' => [
        'keywords' => ['edit artwork', 'edit my artwork', 'change my artwork', 'update artwork', 'delete artwork', 'remove artwork', '~edit', 'i-edit', 'baguhin', 'palitan', 'burahin', 'tanggalin'],
        'en'  => "In the **Artist Portal → My Portfolio** you can edit or delete artworks that are **Pending**, and edit **Rejected** ones to resubmit them. **Approved/Featured** artworks are locked to protect their published record — contact the team if something needs changing.",
        'fil' => "Sa **Artist Portal → My Portfolio**, maaari mong i-edit o burahin ang mga artwork na **Pending**, at i-edit ang mga **Rejected** para i-resubmit. Naka-lock ang mga **Approved/Featured** upang maprotektahan ang na-publish na tala — makipag-ugnayan sa team kung may kailangang baguhin.",
        'links' => [['Artist Login', 'Artist Login', 'artist-login.php']],
        'chips' => ['rejected', 'contact_us'],
    ],
    'profile' => [
        'keywords' => ['~profile', 'edit profile', 'profile picture', 'cover photo', '~bio', '~biography', 'social media', 'facebook link', 'birthday', 'larawan ko', 'profile ko'],
        'en'  => "Artists can update their photo, cover photo, biography, specialization, contact details and social links in **Artist Portal → My Profile**. These show on your public artist page so visitors can learn about you and reach you.",
        'fil' => "Maaaring baguhin ng mga artist ang kanilang litrato, cover photo, talambuhay, espesyalisasyon, contact details at social links sa **Artist Portal → My Profile**. Makikita ang mga ito sa pampublikong artist page mo para makilala at makontak ka ng mga bisita.",
        'links' => [['Artist Login', 'Artist Login', 'artist-login.php']],
        'chips' => ['upload', 'contact_artist'],
    ],

    /* ── Help & site ──────────────────────────────────────────── */
    'contact_us' => [
        'keywords' => ['~contact', 'contact you', 'contact us', '~email', '~phone', '~number', '~call', 'reach', 'facebook page', '~page', '~admin', '~support', 'help desk', '~report', '~problem', '~issue', 'makipag ugnayan', 'makipag-ugnayan', 'kontak', 'numero', 'tawagan', 'reklamo', '~problema'],
        'en'  => "You can reach the Lakbay Sining team here:",
        'fil' => "Makakausap mo ang Lakbay Sining team dito:",
        'live'  => 'contact',
        'chips' => ['about', 'help'],
    ],
    'accessibility' => [
        'keywords' => ['text size', 'font size', 'bigger text', 'bigger', 'larger', 'font', '~text', 'readable', 'magnify', 'palakihin', 'bigger font', 'small text', 'hard to read', 'elderly', 'senior', '~zoom', '~language', 'filipino', 'tagalog', '~english', 'laki ng letra', 'malaking letra', 'maliit ang letra', 'wika', 'lengguwahe'],
        'en'  => "To make text bigger, tap the **Tt** button at the bottom-right of the screen and choose a size (A, A, A). The Virtual Gallery's artwork details also have an **EN / FIL** language switch. And you can chat with me in English or Filipino!",
        'fil' => "Para lumaki ang letra, i-tap ang **Tt** na button sa kanang-ibaba ng screen at pumili ng laki (A, A, A). May **EN / FIL** na pagpipilian din ng wika sa detalye ng artwork sa Virtual Gallery. At pwede mo akong kausapin sa English o Filipino!",
        'chips' => ['gallery', 'help'],
    ],
    'privacy' => [
        'keywords' => ['privacy', 'personal information', 'personal data', 'my data', '~data', 'tracking', 'cookies', '~safe', '~secure', 'datos', 'impormasyon ko', 'ligtas'],
        'en'  => "Your privacy matters. Visitor statistics are **anonymous** — no names, emails or personal details of visitors are collected. Artists' contact details are shown only as they choose to share them on their profile.",
        'fil' => "Mahalaga ang iyong privacy. **Anonymous** ang istatistika ng mga bisita — walang kinokolektang pangalan, email o personal na detalye ng bisita. Ipinapakita lang ang contact details ng mga artist ayon sa pinili nilang ibahagi sa kanilang profile.",
        'chips' => ['contact_us'],
    ],
];
