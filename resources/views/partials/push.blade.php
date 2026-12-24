{{-- What to say about notifications on this device. alerts.js shows the one that fits. --}}
<div data-push-state="default" hidden class="stack"><p>Your phone rings when your manager sends a message or gives you work, even if this app is closed.</p><button class="btn" type="button" data-push-on><x-icon n="bell" />Turn on notifications</button></div>
<div data-push-state="ios" hidden class="stack"><p>On iPhone, notifications work after you add this app to the Home Screen:</p><ol><li>Open this page in Safari and tap Share.</li><li>Choose “Add to Home Screen”.</li><li>Open Task Tracker from the Home Screen and log in.</li></ol></div>
<div data-push-state="denied" hidden><p><b>Notifications are blocked.</b> Open your browser’s settings for this site, allow notifications, then open the app again.</p></div>
<div data-push-state="none" hidden><p>This browser can’t show notifications. New messages still appear here while the app is open. Chrome works best.</p></div>
<div data-push-state="failed" hidden class="stack"><p><b>That didn’t work.</b> Check your internet and try once more.</p><button class="btn" type="button" data-push-on>Try again</button></div>
