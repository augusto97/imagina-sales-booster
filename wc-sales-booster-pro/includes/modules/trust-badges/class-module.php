<?php
/**
 * Trust Badges Module
 *
 * Payment method logos, security seals and trust icons.
 * Auto-detects WC gateways + configurable badges.
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Trust_Badges {

    /** Brand logos on a 40×26 card (marks from Simple Icons, CC0). */
    private const LOGOS = array(
        'visa' => array( 'Visa', '<path fill="#1434CB" transform="translate(6.0 -1.0) scale(1.1667)" d="M9.112 8.262L5.97 15.758H3.92L2.374 9.775c-.094-.368-.175-.503-.461-.658C1.447 8.864.677 8.627 0 8.479l.046-.217h3.3a.904.904 0 01.894.764l.817 4.338 2.018-5.102zm8.033 5.049c.008-1.979-2.736-2.088-2.717-2.972.006-.269.262-.555.822-.628a3.66 3.66 0 011.913.336l.34-1.59a5.207 5.207 0 00-1.814-.333c-1.917 0-3.266 1.02-3.278 2.479-.012 1.079.963 1.68 1.698 2.04.756.367 1.01.603 1.006.931-.005.504-.602.725-1.16.734-.975.015-1.54-.263-1.992-.473l-.351 1.642c.453.208 1.289.39 2.156.398 2.037 0 3.37-1.006 3.377-2.564m5.061 2.447H24l-1.565-7.496h-1.656a.883.883 0 00-.826.55l-2.909 6.946h2.036l.405-1.12h2.488zm-2.163-2.656l1.02-2.815.588 2.815zm-8.16-4.84l-1.603 7.496H8.34l1.605-7.496z"/>' ),
        'mastercard' => array( 'Mastercard', '<circle cx="15.5" cy="13" r="8" fill="#EB001B"/><circle cx="24.5" cy="13" r="8" fill="#F79E1B"/><path d="M20 6.386a8 8 0 0 1 0 13.228 8 8 0 0 1 0-13.228z" fill="#FF5F00"/>' ),
        'amex' => array( 'American Express', '<rect width="40" height="26" fill="#016FD0"/><rect x="3.5" y="6" width="33" height="14" fill="#fff"/><path fill="#016FD0" transform="translate(3.5 -4.32) scale(1.375)" d="M16.015 14.378c0-.32-.135-.496-.344-.622-.21-.12-.464-.135-.81-.135h-1.543v2.82h.675v-1.027h.72c.24 0 .39.024.478.125.12.13.104.38.104.55v.35h.66v-.555c-.002-.25-.017-.376-.108-.516-.06-.08-.18-.18-.33-.234l.02-.008c.18-.072.48-.297.48-.747zm-.87.407l-.028-.002c-.09.053-.195.058-.33.058h-.81v-.63h.824c.12 0 .24 0 .33.05.098.048.156.147.15.255 0 .12-.045.215-.134.27zM20.297 15.837H19v.6h1.304c.676 0 1.05-.278 1.05-.884 0-.28-.066-.448-.187-.582-.153-.133-.392-.193-.73-.207l-.376-.015c-.104 0-.18 0-.255-.03-.09-.03-.15-.105-.15-.21 0-.09.017-.166.09-.21.083-.046.177-.066.272-.06h1.23v-.602h-1.35c-.704 0-.958.437-.958.84 0 .9.776.855 1.407.87.104 0 .18.015.225.06.046.03.082.106.082.18 0 .077-.035.15-.08.18-.06.053-.15.07-.277.07zM0 0v10.096L.81 8.22h1.75l.225.464V8.22h2.043l.45 1.02.437-1.013h6.502c.295 0 .56.057.756.236v-.23h1.787v.23c.307-.17.686-.23 1.12-.23h2.606l.24.466v-.466h1.918l.254.465v-.466h1.858v3.948H20.87l-.36-.6v.585h-2.353l-.256-.63h-.583l-.27.614h-1.213c-.48 0-.84-.104-1.08-.24v.24h-2.89v-.884c0-.12-.03-.12-.105-.135h-.105v1.036H6.067v-.48l-.21.48H4.69l-.202-.48v.465H2.235l-.256-.624H1.4l-.256.624H0V24h23.786v-7.108c-.27.135-.613.18-.973.18H21.09v-.255c-.21.165-.57.255-.914.255H14.71v-.9c0-.12-.018-.12-.12-.12h-.075v1.022h-1.8v-1.066c-.298.136-.643.15-.928.136h-.214v.915h-2.18l-.54-.617-.57.6H4.742v-3.93h3.61l.518.602.554-.6h2.412c.28 0 .74.03.942.225v-.24h2.177c.202 0 .644.045.903.225v-.24h3.265v.24c.163-.164.508-.24.803-.24h1.89v.24c.194-.15.464-.24.84-.24h1.176V0H0zM21.156 14.955c.004.005.006.012.01.016.01.01.024.01.032.02l-.042-.035zM23.828 13.082h.065v.555h-.065zM23.865 15.03v-.005c-.03-.025-.046-.048-.075-.07-.15-.153-.39-.215-.764-.225l-.36-.012c-.12 0-.194-.007-.27-.03-.09-.03-.15-.105-.15-.21 0-.09.03-.16.09-.204.076-.045.15-.05.27-.05h1.223v-.588h-1.283c-.69 0-.96.437-.96.84 0 .9.78.855 1.41.87.104 0 .18.015.224.06.046.03.076.106.076.18 0 .07-.034.138-.09.18-.045.056-.136.07-.27.07h-1.288v.605h1.287c.42 0 .734-.118.9-.36h.03c.09-.134.135-.3.135-.523 0-.24-.045-.39-.135-.526zM18.597 14.208v-.583h-2.235V16.458h2.235v-.585h-1.57v-.57h1.533v-.584h-1.532v-.51M13.51 8.787h.685V11.6h-.684zM13.126 9.543l-.007.006c0-.314-.13-.5-.34-.624-.217-.125-.47-.135-.81-.135H10.43v2.82h.674v-1.034h.72c.24 0 .39.03.487.12.122.136.107.378.107.548v.354h.677v-.553c0-.25-.016-.375-.11-.516-.09-.107-.202-.19-.33-.237.172-.07.472-.3.472-.75zm-.855.396h-.015c-.09.054-.195.056-.33.056H11.1v-.623h.825c.12 0 .24.004.33.05.09.04.15.128.15.25s-.047.22-.134.266zM15.92 9.373h.632v-.6h-.644c-.464 0-.804.105-1.02.33-.286.3-.362.69-.362 1.11 0 .512.123.833.36 1.074.232.238.645.31.97.31h.78l.255-.627h1.39l.262.627h1.36v-2.11l1.272 2.11h.95l.002.002V8.786h-.684v1.963l-1.18-1.96h-1.02V11.4L18.11 8.744h-1.004l-.943 2.22h-.3c-.177 0-.362-.03-.468-.134-.125-.15-.186-.36-.186-.662 0-.285.08-.51.194-.63.133-.135.272-.165.516-.165zm1.668-.108l.464 1.118v.002h-.93l.466-1.12zM2.38 10.97l.254.628H4V9.393l.972 2.205h.584l.973-2.202.015 2.202h.69v-2.81H6.118l-.807 1.904-.876-1.905H3.343v2.663L2.205 8.787h-.997L.01 11.597h.72l.26-.626h1.39zm-.688-1.705l.46 1.118-.003.002h-.915l.457-1.12zM11.856 13.62H9.714l-.85.923-.825-.922H5.346v2.82H8l.855-.932.824.93h1.302v-.94h.838c.6 0 1.17-.164 1.17-.945l-.006-.003c0-.78-.598-.93-1.128-.93zM7.67 15.853l-.014-.002H6.02v-.557h1.47v-.574H6.02v-.51H7.7l.733.82-.764.824zm2.642.33l-1.03-1.147 1.03-1.108v2.253zm1.553-1.258h-.885v-.717h.885c.24 0 .42.098.42.344 0 .243-.15.372-.42.372zM9.967 9.373v-.586H7.73V11.6h2.237v-.58H8.4v-.564h1.527V9.88H8.4v-.507"/>' ),
        'diners' => array( 'Diners Club', '<path fill="#0079BE" transform="translate(10.0 3.0) scale(0.8333)" d="M16.506 11.982a6.026 6.026 0 0 0-3.866-5.618V17.6a6.025 6.025 0 0 0 3.866-5.618zM8.33 17.598V6.365a6.03 6.03 0 0 0-3.863 5.617 6.028 6.028 0 0 0 3.863 5.616zm2.156-15.113A9.497 9.497 0 0 0 .99 11.982a9.495 9.495 0 0 0 9.495 9.494c5.245 0 9.495-4.25 9.496-9.494a9.499 9.499 0 0 0-9.496-9.497Zm-.023 19.888C4.723 22.4 0 17.75 0 12.09 0 5.905 4.723 1.626 10.463 1.627h2.69C18.822 1.627 24 5.903 24 12.09c0 5.658-5.176 10.283-10.848 10.283"/>' ),
        'paypal' => array( 'PayPal', '<path fill="#003087" transform="translate(11.5 4.5) scale(0.7083)" d="M15.607 4.653H8.941L6.645 19.251H1.82L4.862 0h7.995c3.754 0 6.375 2.294 6.473 5.513-.648-.478-2.105-.86-3.722-.86m6.57 5.546c0 3.41-3.01 6.853-6.958 6.853h-2.493L11.595 24H6.74l1.845-11.538h3.592c4.208 0 7.346-3.634 7.153-6.949a5.24 5.24 0 0 1 2.848 4.686M9.653 5.546h6.408c.907 0 1.942.222 2.363.541-.195 2.741-2.655 5.483-6.441 5.483H8.714Z"/>' ),
        'stripe' => array( 'Stripe', '<rect width="40" height="26" fill="#635BFF"/><path fill="#fff" transform="translate(13.0 6.0) scale(0.5833)" d="M13.976 9.15c-2.172-.806-3.356-1.426-3.356-2.409 0-.831.683-1.305 1.901-1.305 2.227 0 4.515.858 6.09 1.631l.89-5.494C18.252.975 15.697 0 12.165 0 9.667 0 7.589.654 6.104 1.872 4.56 3.147 3.757 4.992 3.757 7.218c0 4.039 2.467 5.76 6.476 7.219 2.585.92 3.445 1.574 3.445 2.583 0 .98-.84 1.545-2.354 1.545-1.875 0-4.965-.921-6.99-2.109l-.9 5.555C5.175 22.99 8.385 24 11.714 24c2.641 0 4.843-.624 6.328-1.813 1.664-1.305 2.525-3.236 2.525-5.732 0-4.128-2.524-5.851-6.594-7.305h.003z"/>' ),
        'apple_pay' => array( 'Apple Pay', '<path fill="#000" transform="translate(1.0 -6.0) scale(1.5833)" d="M6.86 8.53c-.3.016-.668.199-.88.456-.191.22-.36.58-.316.918.338.03.675-.169.888-.418.205-.258.345-.603.308-.955zm2.207.42v5.493h.852v-1.877h1.18c1.078 0 1.835-.739 1.835-1.812 0-1.07-.742-1.805-1.808-1.805zm.852.719h.982c.739 0 1.161.396 1.161 1.089 0 .692-.422 1.092-1.164 1.092h-.979zm-3.154.3c-.45.01-.83.28-1.05.28-.235 0-.593-.264-.981-.257a1.446 1.446 0 0 0-1.23.747c-.527.908-.139 2.255.374 2.995.249.366.549.769.944.754.373-.014.52-.242.973-.242.454 0 .586.242.98.235.41-.007.667-.366.915-.733.286-.417.403-.82.41-.841-.007-.008-.79-.308-.797-1.209-.008-.754.615-1.113.644-1.135-.352-.52-.9-.578-1.09-.593a1.123 1.123 0 0 0-.092-.002zm8.204.397c-.99 0-1.606.533-1.652 1.256h.777c.072-.358.369-.586.845-.586.502 0 .803.266.803.711v.309l-1.097.064c-.951.054-1.488.484-1.488 1.184 0 .72.548 1.207 1.332 1.207.526 0 1.032-.281 1.264-.727h.019v.659h.788v-2.76c0-.803-.62-1.317-1.591-1.317zm1.94.072l1.446 4.009c0 .003-.073.24-.073.247-.125.41-.33.571-.711.571-.069 0-.206 0-.267-.015v.666c.06.011.267.019.335.019.83 0 1.226-.312 1.568-1.283l1.5-4.214h-.868l-1.012 3.259h-.015l-1.013-3.26zm-1.167 2.189v.316c0 .521-.45.917-1.024.917-.442 0-.731-.228-.731-.579 0-.342.278-.56.769-.593z"/>' ),
        'google_pay' => array( 'Google Pay', '<path fill="#4285F4" transform="translate(5.0 -1.4) scale(1.25)" d="M3.963 7.235A3.963 3.963 0 00.422 9.419a3.963 3.963 0 000 3.559 3.963 3.963 0 003.541 2.184c1.07 0 1.97-.352 2.627-.957.748-.69 1.18-1.71 1.18-2.916a4.722 4.722 0 00-.07-.806H3.964v1.526h2.14a1.835 1.835 0 01-.79 1.205c-.356.241-.814.379-1.35.379-1.034 0-1.911-.697-2.225-1.636a2.375 2.375 0 010-1.517c.314-.94 1.191-1.636 2.225-1.636a2.152 2.152 0 011.52.594l1.132-1.13a3.808 3.808 0 00-2.652-1.033z"/><path fill="#5F6368" transform="translate(5.0 -1.4) scale(1.25)" d="M10.464 7.785v6.9h.886V11.89h1.465c.603 0 1.11-.196 1.522-.588a1.911 1.911 0 00.635-1.464 1.92 1.92 0 00-.635-1.456 2.125 2.125 0 00-1.522-.598zm2.427.85a1.156 1.156 0 01.823.365 1.176 1.176 0 010 1.686 1.171 1.171 0 01-.877.357H11.35V8.635h1.487a1.156 1.156 0 01.054 0zm4.124 1.175c-.842 0-1.477.308-1.907.925l.781.491c.288-.417.68-.626 1.175-.626a1.255 1.255 0 01.856.323 1.009 1.009 0 01.366.785v.202c-.34-.193-.774-.289-1.3-.289-.617 0-1.11.145-1.479.434-.37.288-.554.677-.554 1.165a1.476 1.476 0 00.525 1.156c.35.308.785.463 1.305.463.61 0 1.098-.27 1.465-.81h.038v.655h.848v-2.909c0-.61-.19-1.09-.568-1.44-.38-.35-.896-.525-1.551-.525zm2.263.154l1.946 4.422-1.098 2.38h.915L24 9.963h-.965l-1.368 3.391h-.02l-1.406-3.39zm-2.146 2.368c.494 0 .88.11 1.156.33 0 .372-.147.696-.44.973a1.413 1.413 0 01-.997.414 1.081 1.081 0 01-.69-.232.708.708 0 01-.293-.578c0-.257.12-.47.363-.647.24-.173.54-.26.9-.26Z"/>' ),
        'mercadopago' => array( 'Mercado Pago', '<ellipse cx="20" cy="12.6" rx="11.9" ry="7.7" fill="#00BCFF"/><path fill="#0A0080" transform="translate(7.5 0.5) scale(1.0417)" d="M11.115 16.479a.93.927 0 0 1-.939-.886c-.002-.042-.006-.155-.103-.155-.04 0-.074.023-.113.059-.112.103-.254.206-.46.206a.816.814 0 0 1-.305-.066c-.535-.214-.542-.578-.521-.725.006-.038.007-.08-.02-.11l-.032-.03h-.034c-.027 0-.055.012-.093.039a.788.786 0 0 1-.454.16.7.699 0 0 1-.253-.05c-.708-.27-.65-.928-.617-1.126.005-.041-.005-.072-.03-.092l-.05-.04-.047.043a.728.726 0 0 1-.505.203.73.728 0 0 1-.732-.725c0-.4.328-.722.732-.722.364 0 .675.27.721.63l.026.195.11-.165c.01-.018.307-.46.852-.46.102 0 .21.016.316.05.434.13.508.52.519.68.008.094.075.1.09.1.037 0 .064-.024.083-.045a.746.744 0 0 1 .54-.225c.128 0 .263.03.402.09.69.293.379 1.158.374 1.167-.058.144-.061.207-.005.244l.027.013h.02c.03 0 .07-.014.134-.035.093-.032.235-.08.367-.08a.944.942 0 0 1 .94.93.936.934 0 0 1-.94.928zm7.302-4.171c-1.138-.98-3.768-3.24-4.481-3.77-.406-.302-.685-.462-.928-.533a1.559 1.554 0 0 0-.456-.07c-.182 0-.376.032-.58.095-.46.145-.918.505-1.362.854l-.023.018c-.414.324-.84.66-1.164.73a1.986 1.98 0 0 1-.43.049c-.362 0-.687-.104-.81-.258-.02-.025-.007-.066.04-.125l.008-.008 1-1.067c.783-.774 1.525-1.506 3.23-1.545h.085c1.062 0 2.12.469 2.24.524a7.03 7.03 0 0 0 3.056.724c1.076 0 2.188-.263 3.354-.795a9.135 9.11 0 0 0-.405-.317c-1.025.44-2.003.66-2.946.66-.962 0-1.925-.229-2.858-.68-.05-.022-1.22-.567-2.44-.57-.032 0-.065 0-.096.002-1.434.033-2.24.536-2.782.976-.528.013-.982.138-1.388.25-.361.1-.673.186-.979.185-.125 0-.35-.01-.37-.012-.35-.01-2.115-.437-3.518-.962-.143.1-.28.203-.415.31 1.466.593 3.25 1.053 3.812 1.089.157.01.323.027.491.027.372 0 .744-.103 1.104-.203.213-.059.446-.123.692-.17l-.196.194-1.017 1.087c-.08.08-.254.294-.14.557a.705.703 0 0 0 .268.292c.243.162.677.27 1.08.271.152 0 .297-.015.43-.044.427-.095.874-.448 1.349-.82.377-.296.913-.672 1.323-.782a1.494 1.49 0 0 1 .37-.05.611.61 0 0 1 .095.005c.27.034.533.125 1.003.472.835.62 4.531 3.815 4.566 3.846.002.002.238.203.22.537-.007.186-.11.352-.294.466a.902.9 0 0 1-.484.15.804.802 0 0 1-.428-.124c-.014-.01-1.28-1.157-1.746-1.543-.074-.06-.146-.115-.22-.115a.122.122 0 0 0-.096.045c-.073.09.01.212.105.294l1.48 1.47c.002 0 .184.17.204.395.012.244-.106.447-.35.606a.957.955 0 0 1-.526.171.766.764 0 0 1-.42-.127l-.214-.206a21.035 20.978 0 0 0-1.08-1.009c-.072-.058-.148-.112-.221-.112a.127.127 0 0 0-.094.038c-.033.037-.056.103.028.212a.698.696 0 0 0 .075.083l1.078 1.198c.01.01.222.26.024.511l-.038.048a1.18 1.178 0 0 1-.1.096c-.184.15-.43.164-.527.164a.8.798 0 0 1-.147-.012c-.106-.018-.178-.048-.212-.089l-.013-.013c-.06-.06-.602-.609-1.054-.98-.059-.05-.133-.11-.21-.11a.128.128 0 0 0-.096.042c-.09.096.044.24.1.293l.92 1.003a.204.204 0 0 1-.033.062c-.033.044-.144.155-.479.196a.91.907 0 0 1-.122.007c-.345 0-.712-.164-.902-.264a1.343 1.34 0 0 0 .13-.576 1.368 1.365 0 0 0-1.42-1.357c.024-.342-.025-.99-.697-1.274a1.455 1.452 0 0 0-.575-.125c-.146 0-.287.025-.42.075a1.153 1.15 0 0 0-.671-.564 1.52 1.515 0 0 0-.494-.085c-.28 0-.537.08-.767.242a1.168 1.165 0 0 0-.903-.43 1.173 1.17 0 0 0-.82.335c-.287-.217-1.425-.93-4.467-1.613a17.39 17.344 0 0 1-.692-.189 4.822 4.82 0 0 0-.077.494l.67.157c3.108.682 4.136 1.391 4.309 1.525a1.145 1.142 0 0 0-.09.442 1.16 1.158 0 0 0 1.378 1.132c.096.467.406.821.879 1.003a1.165 1.162 0 0 0 .415.08c.09 0 .179-.012.266-.034.086.22.282.493.722.668a1.233 1.23 0 0 0 .457.094c.122 0 .241-.022.355-.063a1.373 1.37 0 0 0 1.269.841c.37.002.726-.147.985-.41.221.121.688.341 1.163.341.06 0 .118-.002.175-.01.47-.059.689-.24.789-.382a.571.57 0 0 0 .048-.078c.11.032.234.058.373.058.255 0 .501-.086.75-.265.244-.174.418-.424.444-.637v-.01c.083.017.167.026.251.026.265 0 .527-.082.773-.242.48-.31.562-.715.554-.98a1.28 1.279 0 0 0 .978-.194 1.04 1.04 0 0 0 .502-.808 1.088 1.085 0 0 0-.16-.653c.804-.342 2.636-1.003 4.795-1.483a4.734 4.721 0 0 0-.067-.492 27.742 27.667 0 0 0-5.049 1.62zm5.123-.763c0 4.027-5.166 7.293-11.537 7.293-6.372 0-11.538-3.266-11.538-7.293 0-4.028 5.165-7.293 11.539-7.293 6.371 0 11.537 3.265 11.537 7.293zm.46.004c0-4.272-5.374-7.755-12-7.755S.002 7.277.002 11.55L0 12.004c0 4.533 4.695 8.203 11.999 8.203 7.347 0 12-3.67 12-8.204z"/>' ),
    );

    /** Card height in px; the width follows (40:26). */
    private const HEIGHTS = array( 'small' => 26, 'medium' => 32, 'large' => 40 );

    /**
     * Every badge: brand logos have 'svg'; the rest are an icon and a text.
     * (Also used by the admin preview's sample.)
     */
    public static function registry(): array {
        $all = array();
        foreach ( self::LOGOS as $id => $logo ) {
            $all[ $id ] = array( 'label' => $logo[0], 'svg' => $logo[1] );
        }
        return $all + array(
            'cod'        => array( 'label' => __( 'Cash on delivery', 'wsb-pro' ), 'icon' => 'truck' ),
            'bank'       => array( 'label' => __( 'Bank transfer', 'wsb-pro' ), 'icon' => 'store' ),
            'ssl_secure' => array( 'label' => __( 'SSL encrypted', 'wsb-pro' ), 'icon' => 'lock' ),
            'money_back' => array( 'label' => __( 'Money back', 'wsb-pro' ), 'icon' => 'shield' ),
        );
    }

    /** Settings with their defaults (shared by render() and has_content()). */
    public function settings( array $config ): array {
        return wp_parse_args( $config['settings'] ?? array(), array(
            'title'          => __( 'Secure payment', 'wsb-pro' ),
            'title_icon'     => true,
            'show_visa'      => false,
            'show_mastercard' => false,
            'show_amex'      => false,
            'show_diners'    => false,
            'show_paypal'    => false,
            'show_stripe'    => false,
            'show_apple_pay' => false,
            'show_google_pay' => false,
            'show_mercadopago' => false,
            'show_cod'       => false,
            'show_bank'      => false,
            'show_ssl'       => true,
            'show_money_back' => false,
            'show_labels'    => false,
            'auto_detect'    => true,
            'custom1_url'    => '',
            'custom1_label'  => '',
            'custom2_url'    => '',
            'custom2_label'  => '',
            'custom3_url'    => '',
            'custom3_label'  => '',
            'size'           => 'medium',
            'width'          => 'full',
            'margin_top'     => 12,
            'margin_bottom'  => 12,
        ) );
    }

    public function render( $product, array $config ): void {
        $s = $this->settings( $config );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'alignment'     => 'center',
            'grayscale'     => false,
            'bg_color'      => 'transparent',
            'border'        => 'none',
            'border_color'  => '#E5E7EB',
            'border_radius' => WSB_UI::radius(),
            'gap'           => 6,
            'padding'       => '8px 0',
        ) );

        // Resolve which badges to show.
        $badges = $this->resolve_badges( $s );
        if ( empty( $badges ) && ! $this->has_custom( $s ) ) return;

        $align = in_array( $d['alignment'], array( 'left', 'center', 'right' ), true ) ? $d['alignment'] : 'center';
        $css   = WSB_UI::vars( 'wsb-tb', array( 'bg' => $d['bg_color'], 'border' => $d['border_color'] ) ) . sprintf(
            '--wsb-tb-h:%dpx;gap:%dpx;border-style:%s;border-radius:%dpx;padding:%s;margin-top:%dpx;margin-bottom:%dpx;',
            self::HEIGHTS[ $s['size'] ] ?? self::HEIGHTS['medium'],
            absint( $d['gap'] ),
            in_array( $d['border'], array( 'solid', 'dashed' ), true ) ? $d['border'] : 'none',
            absint( $d['border_radius'] ),
            preg_match( '/^(\d+(\.\d+)?(px|em|rem|%)?\s*){1,4}$/', trim( (string) $d['padding'] ) ) ? trim( $d['padding'] ) : '8px 0',
            absint( $s['margin_top'] ),
            absint( $s['margin_bottom'] )
        );

        $classes = 'wsb-tb wsb-tb--' . $align . ( $d['grayscale'] ? ' wsb-tb--grayscale' : '' ) . ( 'full' === $s['width'] ? '' : ' wsb-tb--fit' );
        $labels  = ! empty( $s['show_labels'] );

        ?>
        <div class="<?php echo esc_attr( $classes ); ?>"
             data-wsb-module="trust_badges"
             style="<?php echo esc_attr( $css ); ?>">

            <?php if ( '' !== trim( (string) $s['title'] ) ) : ?>
            <span class="wsb-tb__title"><?php echo $s['title_icon'] ? WSB_UI::icon( 'lock', '', 15 ) : ''; // phpcs:ignore -- static markup. ?><?php echo esc_html( $s['title'] ); ?></span>
            <?php endif; ?>

            <ul class="wsb-tb__badges">
                <?php foreach ( $badges as $id => $badge ) : ?>
                <li class="wsb-tb__badge wsb-tb__badge--<?php echo esc_attr( $id ); ?>">
                    <?php if ( ! empty( $badge['svg'] ) ) : ?>
                    <span class="wsb-tb__card">
                        <svg viewBox="0 0 40 26" preserveAspectRatio="xMidYMid slice" focusable="false" <?php echo $labels ? 'aria-hidden="true"' : 'role="img" aria-label="' . esc_attr( $badge['label'] ) . '"'; ?>><?php if ( ! $labels ) : ?><title><?php echo esc_html( $badge['label'] ); ?></title><?php endif; ?><?php echo $badge['svg']; // phpcs:ignore -- static markup from LOGOS. ?></svg>
                    </span>
                    <?php if ( $labels ) : ?><span class="wsb-tb__label"><?php echo esc_html( $badge['label'] ); ?></span><?php endif; ?>
                    <?php else : ?>
                    <span class="wsb-tb__card wsb-tb__card--text"><?php echo WSB_UI::icon( (string) ( $badge['icon'] ?? 'check' ) ); // phpcs:ignore -- static markup. ?><?php echo esc_html( $badge['label'] ); ?></span>
                    <?php endif; ?>
                </li>
                <?php endforeach; ?>

                <?php // The merchant's own images.
                for ( $c = 1; $c <= 3; $c++ ) :
                    $url   = trim( (string) $s[ "custom{$c}_url" ] );
                    $label = (string) $s[ "custom{$c}_label" ];
                    if ( '' === $url ) continue;
                ?>
                <li class="wsb-tb__badge wsb-tb__badge--custom">
                    <span class="wsb-tb__card"><img src="<?php echo esc_url( $url ); ?>" alt="<?php echo esc_attr( $labels ? '' : $label ); ?>"<?php echo $label ? ' title="' . esc_attr( $label ) . '"' : ''; ?> loading="lazy" /></span>
                    <?php if ( $labels && '' !== $label ) : ?><span class="wsb-tb__label"><?php echo esc_html( $label ); ?></span><?php endif; ?>
                </li>
                <?php endfor; ?>
            </ul>
        </div>
        <?php
    }

    public function has_content( $product, array $config ): bool {
        $s = $this->settings( $config );
        return $this->has_custom( $s ) || $this->resolve_badges( $s );
    }

    /** Whether the merchant added an image of their own. */
    private function has_custom( array $s ): bool {
        return '' !== trim( $s['custom1_url'] . $s['custom2_url'] . $s['custom3_url'] );
    }

    public function get_ajax_data( $product ): array { return array(); }
    public function is_critical(): bool { return false; }

    /**
     * Gateways (by ID) and the badges they prove the store accepts.
     * Card processors mean the store takes the major card brands.
     */
    private static $gateway_badges = array(
        'stripe'                          => array( 'visa', 'mastercard', 'amex' ),
        'stripe_cc'                       => array( 'visa', 'mastercard', 'amex' ),
        'woocommerce_payments'            => array( 'visa', 'mastercard', 'amex' ),
        'ppcp-credit-card-gateway'        => array( 'visa', 'mastercard', 'amex' ),
        'square_credit_card'              => array( 'visa', 'mastercard', 'amex' ),
        'braintree_credit_card'           => array( 'visa', 'mastercard', 'amex' ),
        'authorize_net_cim_credit_card'   => array( 'visa', 'mastercard', 'amex' ),
        'woo-mercado-pago-custom'         => array( 'visa', 'mastercard', 'amex', 'mercadopago' ),
        'woo-mercado-pago-basic'          => array( 'mercadopago' ),
        'ppcp-gateway'                    => array( 'paypal' ),
        'paypal'                          => array( 'paypal' ),
        'ppec_paypal'                     => array( 'paypal' ),
        'braintree_paypal'                => array( 'paypal' ),
        'cod'                             => array( 'cod' ),
        'bacs'                            => array( 'bank' ),
    );

    /**
     * Badges to show: the ones the admin switched on, plus (auto-detect)
     * the ones backed by an enabled WooCommerce gateway. The "SSL" seal is
     * never shown on a site that is not served over HTTPS — that would be a
     * false security claim.
     */
    private function resolve_badges( array $s ): array {
        $ids = array();

        $toggle_map = array(
            'visa' => 'show_visa', 'mastercard' => 'show_mastercard', 'amex' => 'show_amex', 'diners' => 'show_diners',
            'paypal' => 'show_paypal', 'stripe' => 'show_stripe',
            'apple_pay' => 'show_apple_pay', 'google_pay' => 'show_google_pay',
            'mercadopago' => 'show_mercadopago',
            'cod' => 'show_cod', 'bank' => 'show_bank',
            'ssl_secure' => 'show_ssl', 'money_back' => 'show_money_back',
        );
        foreach ( $toggle_map as $badge_id => $setting_key ) {
            if ( ! empty( $s[ $setting_key ] ) ) $ids[ $badge_id ] = true;
        }

        if ( ! empty( $s['auto_detect'] ) ) {
            foreach ( self::get_active_gateways() as $gateway ) {
                foreach ( self::$gateway_badges[ $gateway ] ?? array() as $badge_id ) {
                    $ids[ $badge_id ] = true;
                }
            }
        }

        if ( ! is_ssl() ) unset( $ids['ssl_secure'] );

        // Registry order, so the strip looks the same on every product.
        $result = array();
        foreach ( self::registry() as $id => $badge ) {
            if ( isset( $ids[ $id ] ) ) $result[ $id ] = $badge;
        }
        return (array) apply_filters( 'wsb/trust_badges/badges', $result, $s );
    }

    /**
     * IDs of the payment gateways the store has enabled.
     *
     * Enabled gateways, not get_available_payment_gateways(): that one
     * depends on the current visitor's cart and address, and the result is
     * cached for everybody. Cached in a transient (flushed when a gateway's
     * settings or the active plugins change) so product pages do not load
     * every gateway's settings.
     *
     * @return string[]
     */
    public static function get_active_gateways(): array {
        $cached = get_transient( 'wsb_active_gateways' );
        if ( is_array( $cached ) ) return $cached;

        if ( ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) return array();

        $ids = array();
        foreach ( WC()->payment_gateways()->payment_gateways() as $id => $gateway ) {
            if ( isset( $gateway->enabled ) && 'yes' === $gateway->enabled ) $ids[] = (string) $id;
        }
        set_transient( 'wsb_active_gateways', $ids, DAY_IN_SECONDS );

        return $ids;
    }

    /** Keep the gateway list fresh. */
    public static function register_hooks(): void {
        $flush = static function () { delete_transient( 'wsb_active_gateways' ); };
        add_action( 'updated_option', static function ( $option ) use ( $flush ) {
            if ( 0 === strpos( (string) $option, 'woocommerce_' ) && '_settings' === substr( (string) $option, -9 ) ) $flush();
        } );
        add_action( 'added_option', static function ( $option ) use ( $flush ) {
            if ( 0 === strpos( (string) $option, 'woocommerce_' ) && '_settings' === substr( (string) $option, -9 ) ) $flush();
        } );
        add_action( 'update_option_woocommerce_gateway_order', $flush );
        add_action( 'activated_plugin', $flush );
        add_action( 'deactivated_plugin', $flush );
    }
}
