<?php
session_name("litecord");
session_start();

if (!isset($_SESSION['user_id'])) {
   header("Location: login-signup.php");
   exit(); // Ensure the script stops executing after redirect
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
   <meta charset="UTF-8" />
   <meta name="viewport" content="width=device-width, initial-scale=1.0" />
   <title>Litecord</title>
   <link rel="icon" type="image/x-icon" href="images/icon.ico">
   <link rel="stylesheet" href="icons/font-awesome-4.7.0/css/font-awesome.min.css" />
   <link rel="stylesheet" href="css/main.css" />
   <link rel="preconnect" href="https://fonts.googleapis.com" />
   <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />


   <link
      href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&family=Source+Sans+3:ital,wght@0,200..900;1,200..900&display=swap"
      rel="stylesheet" />


   <script src="js/index.js" type="text/javascript"></script>
   <script src="https://cdn.socket.io/4.0.1/socket.io.min.js"></script>
   <script src="js/utils.js"></script>

   <script>
      const socket = io("http://localhost:3000");
      socket.on("connect", () => {
         console.log("Connected to WebSocket server with ID:", socket.id);

         // Register the current user with their socket ID
         const user_id = "<?php echo $_SESSION['user_id']; ?>"; // Get user ID from session
         socket.emit("registerUser", user_id);
      });

      socket.on("receivePrivateMessage", (data) => {
         console.log("New DM received:", data); // Debugging log
         recieveDM(data);

      });

      socket.on("receiveChannelMessage", (data) => {
         console.log("New Channel Message received:", data); // Debugging log
         receiveChannelMessage(data);

      });

      socket.on("voiceChannelUsersUpdate", async ({
         channel_id,
         users
      }) => {
         // Remove old user list if it exists
         const existing = document.querySelector(`.voice-users[data-parent-id="${channel_id}"]`);
         if (existing) existing.remove();

         // If no users, do not add a new user list at all
         if (!users || users.length === 0) return;

         const channelDiv = document.querySelector(`.channel[data-channel-id="${channel_id}"]`);
         if (!channelDiv) return;

         const joiningDiv = document.getElementById(`joining-${channel_id}`);
         if (joiningDiv) joiningDiv.remove();

         const userList = document.createElement("div");
         userList.className = "voice-users";
         userList.setAttribute("data-parent-id", channel_id);

         for (const userId of users) {
            try {
               const username = await getUsername(userId);
               console.log("Username " + username);
               const profilePic = await getProfilePicture(userId);

               const userDiv = document.createElement("div");
               userDiv.className = "voice-user";
               userDiv.innerHTML = `
                  <div class="voice-user-info">
                     <img src="${profilePic}" alt="${username}" class="voice-user-pic" />
                     <span class="voice-username">${username}</span>
                  </div>
               `;


               userList.appendChild(userDiv);
            } catch (err) {
               console.error(`Failed to load user info for ID ${userId}`, err);
            }
         }

         // Only insert the list if there were valid users
         if (userList.children.length > 0) {
            channelDiv.insertAdjacentElement("afterend", userList);
         }
      });


      async function recieveDM(data) {
         const channel = getCurrentChannelSelected();
         const currentFriend = getCurrentlySelectedFriend();
         const username = "<?php echo htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8'); ?>";
         const userId = await getUserId(username);
         console.log("Channel: " + channel + " Friend: " + currentFriend + "Our User ID " + userId);

         // Check if the currently selected DM is with the sender
         if (getCurrentChannelSelected() === "dm" && getCurrentlySelectedFriend() === data.sender_id) {
            console.log("Appending.. 1");
            appendMessage(data.sender_username, data.message);
         } else if (getCurrentChannelSelected() === "dm" && getCurrentlySelectedFriend() === data.recipient_id && data.sender_id === userId) {
            console.log("Appending.. 2");
            appendMessage(data.sender_username, data.message);
         } else {
            console.log("Message received, but not in the selected DM. No append.");
         }
      }

      async function receiveChannelMessage(data) {
         const channel = getCurrentChannelSelected();
         const currentFriend = getCurrentlySelectedFriend();
         const username = "<?php echo htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8'); ?>";
         const userId = await getUserId(username);
         console.log("Channel: " + channel + " Friend: " + currentFriend + "Our User ID " + userId);

         // Check if the currently selected DM is with the sender
         if (getCurrentChannelSelected() === "channel" && getCurrentlySelectedChannelId() === data.channel_id) {
            console.log("Appending.. 1");
            appendMessage(data.sender_username, data.message);
         } else {
            console.log("Message received, but not in the selected Server Channel. No append.");
         }
      }

      async function sendMessage() {

         const channel = getCurrentChannelSelected();
         const channelId = getCurrentlySelectedChannelId();
         const message = document.getElementById("messageid").value;
         const username = "<?php echo htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8'); ?>";
         console.log("Current User:", username);
         console.log("Current Channel Id: " + channelId);

         if (channel == "dm") {
            console.log("Sending DM Message");

            const senderId = await getUserId(username);
            //const convoId = await getPrivateConversationId(senderId, getCurrentlySelectedFriend()); // Wait for the conversation ID
            const recipientId = getCurrentlySelectedFriend();

            //console.log("Conversation ID:", convoId);

            socket.emit("sendPrivateMessage", {
               sender_username: username,
               user_id: senderId,
               recipient_id: recipientId,
               message
            });

            appendMessage(username, message);

         } else if (channel == "channel") {
            console.log("Sending Server Channel Message");
            const senderId = await getUserId(username);

            socket.emit("sendChannelMessage", {
               sender_username: username,
               user_id: senderId,
               channel_id: channelId,
               message
            });

            appendMessage(username, message);
         }

         //document.getElementById("messageid").value = "";
      }

      // Function to add messages to the chat UI
      async function appendMessage(sender, message, timestamp = null) {

         const noMessagesDiv = document.getElementById("no-messages-found");
         if (noMessagesDiv) noMessagesDiv.remove();

         const messageContainer = document.getElementById("message-container");
         const messageElement = document.createElement("div");
         messageElement.classList.add("message");

         if (!timestamp) {
            const now = new Date();
            timestamp = now.toISOString();
         }

         const formattedTimestamp = formatTimestamp(timestamp);

         const img = document.createElement("img");
         img.alt = sender;
         img.classList.add("message-profile-pic");

         try {
            const currentUsername = document.querySelector(".username").textContent.trim();

            if (sender === currentUsername) {
               console.log("HG");
               // Use already-loaded profile pic for current user
               const profilePicSrc = document.getElementById("profile-pic").src;
               img.src = profilePicSrc || "images/default.jpg";
            } else {
               // Otherwise, fetch dynamically
               img.src = "images/loading.gif"; // temporary
               const userId = await getUserId(sender);
               const profilePic = await getProfilePicture(userId);
               img.src = profilePic || "images/default.jpg";
            }
         } catch (error) {
            img.src = "images/default.jpg";
         }

         img.onerror = () => {
            img.src = "images/default.jpg";
         };

         const messageContent = document.createElement("div");
         messageContent.classList.add("message-content");
         messageContent.innerHTML = `<strong>${sender}</strong> ${message}`;

         const messageTimestamp = document.createElement("div");
         messageTimestamp.classList.add("message-timestamp");
         messageTimestamp.textContent = formattedTimestamp;

         messageElement.appendChild(img);
         messageElement.appendChild(messageContent);
         messageElement.appendChild(messageTimestamp);

         messageContainer.appendChild(messageElement);
         messageContainer.scrollTop = messageContainer.scrollHeight;
      }

      /**
       * Formats the timestamp based on how long ago the message was sent.
       * @param {string} timestamp - The timestamp in ISO format (YYYY-MM-DDTHH:MM:SSZ or similar).
       * @returns {string} - Formatted timestamp (Today at HH:MM AM/PM, Yesterday at HH:MM AM/PM, or M/D/YYYY HH:MM AM/PM).
       */
      function formatTimestamp(timestamp) {
         const messageDate = new Date(timestamp);
         const now = new Date();

         // Get date components
         const messageDay = messageDate.getDate();
         const messageMonth = messageDate.getMonth() + 1; // Months are 0-based
         const messageYear = messageDate.getFullYear();

         const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
         const yesterday = new Date(today);
         yesterday.setDate(today.getDate() - 1);

         // Format time as HH:MM AM/PM
         const formattedTime = messageDate.toLocaleTimeString("en-US", {
            hour: "numeric",
            minute: "2-digit",
            hour12: true,
         });

         if (messageDate >= today) {
            return `Today at ${formattedTime}`;
         } else if (messageDate >= yesterday) {
            return `Yesterday at ${formattedTime}`;
         } else {
            return `${messageMonth}/${messageDay}/${messageYear} ${formattedTime}`;
         }
      }

      const peers = {};
      let isMuted = false;
      let isDeafened = false;
      let localStream = null;
      let wasMutedBeforeDeafen = false; // new variable

      async function joinVoiceChannelWebRTC(channelId) {

         socket.off("webrtc-users-in-channel");
         socket.off("webrtc-signal");

         showVoiceConnected(channelId);

         try {
            localStream = await navigator.mediaDevices.getUserMedia({
               audio: true
            });
         } catch (err) {
            disconnectFromVoice(channelId);
            console.error("Failed to access microphone:", err);
            alert("Microphone access is required to join the voice channel. Please allow microphone permissions.");
            return; // Stop here if no microphone access
         }


         socket.on("webrtc-users-in-channel", (otherUsers) => {
            otherUsers.forEach(peerId => createOffer(peerId, channelId));
         });

         socket.on("webrtc-signal", async ({
            from,
            data
         }) => {
            if (!peers[from]) {
               await createAnswer(from, channelId);
            }

            if (data.type === "offer") {
               await peers[from].setRemoteDescription(new RTCSessionDescription(data));
               const answer = await peers[from].createAnswer();
               await peers[from].setLocalDescription(answer);
               socket.emit("webrtc-signal", {
                  to: from,
                  channel_id: channelId,
                  data: peers[from].localDescription
               });
            } else if (data.type === "answer") {
               await peers[from].setRemoteDescription(new RTCSessionDescription(data));
            } else if (data.candidate) {
               await peers[from].addIceCandidate(new RTCIceCandidate(data.candidate));
            }
         });

         socket.emit("joinVoiceChannel", {
            user_id: await getCurrentUserId(),
            channel_id: channelId
         });
      }

      async function createOffer(peerId, channelId) {
         const peer = new RTCPeerConnection();
         peers[peerId] = peer;

         localStream.getTracks().forEach(track => peer.addTrack(track, localStream));

         peer.onicecandidate = (event) => {
            if (event.candidate) {
               socket.emit("webrtc-signal", {
                  to: peerId,
                  channel_id: channelId,
                  data: {
                     candidate: event.candidate
                  }
               });
            }
         };

         peer.ontrack = (event) => {
            const audio = document.createElement("audio");
            audio.srcObject = event.streams[0];
            audio.autoplay = true;
            document.body.appendChild(audio); // Or append to a user container
         };

         const offer = await peer.createOffer();
         await peer.setLocalDescription(offer);

         socket.emit("webrtc-signal", {
            to: peerId,
            channel_id: channelId,
            data: offer
         });
      }

      async function createAnswer(peerId, channelId) {
         const peer = new RTCPeerConnection();
         peers[peerId] = peer;

         localStream.getTracks().forEach(track => peer.addTrack(track, localStream));

         peer.onicecandidate = (event) => {
            if (event.candidate) {
               socket.emit("webrtc-signal", {
                  to: peerId,
                  channel_id: channelId,
                  data: {
                     candidate: event.candidate
                  }
               });
            }
         };

         peer.ontrack = (event) => {
            const audio = document.createElement("audio");
            audio.srcObject = event.streams[0];
            audio.autoplay = true;
            document.body.appendChild(audio);
         };
      }

      function leaveVoiceChannelWebRTC() {
         Object.values(peers).forEach(peer => peer.close());
         Object.keys(peers).forEach(id => delete peers[id]);

         if (localStream) {
            localStream.getTracks().forEach(track => track.stop());
         }
      }

      document.addEventListener("DOMContentLoaded", () => {
         const muteBtn = document.getElementById("mute-btn");
         const deafenBtn = document.getElementById("deafen-btn");

         muteBtn.addEventListener("click", () => {
            if (isDeafened) {
               // 🎯 If deafened, undeafen first
               isDeafened = false;
               isMuted = false;
            } else {
               // 🎯 Normal mute/unmute toggle
               isMuted = !isMuted;
            }

            applyMuteDeafenState();
         });


         deafenBtn.addEventListener("click", () => {
            if (isDeafened) {
               // 🎯 If currently deafened, undeafen
               isDeafened = false;
               isMuted = wasMutedBeforeDeafen; // restore previous mute state
            } else {
               // 🎯 If not deafened, deafen now
               wasMutedBeforeDeafen = isMuted;
               isDeafened = true;
               isMuted = true; // mute while deafened
            }

            applyMuteDeafenState();
         });

         function applyMuteDeafenState() {
            if (localStream) {
               localStream.getAudioTracks().forEach(track => {
                  track.enabled = !isMuted;
               });
            }

            const micButton = document.getElementById("mute-btn");
            const micIcon = micButton.querySelector("i");

            const headphonesButton = document.getElementById("deafen-btn");
            const headphonesIcon = headphonesButton.querySelector("i");

            micIcon.className = isMuted ? "fa fa-microphone-slash" : "fa fa-microphone";
            micButton.classList.toggle("muted", isMuted); // ✅ toggle muted class

            headphonesIcon.className = isDeafened ? "fa fa-volume-off" : "fa fa-volume-up";
            headphonesButton.classList.toggle("muted", isDeafened); // ✅ toggle muted class


            const allAudios = document.querySelectorAll("audio");
            allAudios.forEach(audio => {
               audio.muted = isDeafened;
            });
         }

      });

      document.addEventListener("DOMContentLoaded", () => {
         const copyBtn = document.getElementById("copy-username-btn");

         if (copyBtn) {
            copyBtn.addEventListener("click", () => {
               const usernameElement = document.getElementById("profile-username");
               if (!usernameElement) return;

               const username = usernameElement.childNodes[0]?.textContent.trim();
               if (!username) return;

               navigator.clipboard.writeText(username)
                  .then(() => {
                     showCopiedPopup(copyBtn);
                  })
                  .catch(err => {
                     console.error("Failed to copy username:", err);
                  });
            });
         }
      });

      function showCopiedPopup(button) {
         // Create the "Copied!" popup
         const popup = document.createElement("div");
         popup.textContent = "Copied!";
         popup.className = "copied-popup";

         // Position it near the button
         button.parentElement.appendChild(popup);

         // Auto-remove after 2 seconds
         setTimeout(() => {
            popup.remove();
         }, 2000);
      }
   </script>

</head>

<body>
   <div class="top-bar">
      <div class="logo">LITECORD</div>
      <div class="channel-name" id="server-name">Server Name</div>
      <div class="search-bar" id="search-bar">
         <i class="fa fa-search"></i>
         <input type="text" id="searchid" placeholder="Search" />
      </div>

      <div class="icons">
         <button id="help-button" class="bar-btn">
            <i class="fa fa-question-circle-o"></i>
         </button>
      </div>
   </div>
   <script>
   document.getElementById("help-button").addEventListener("click", function() {
      window.location.href = "help.html"; // Change this to your target page
   });
</script>
   <div class="main-content">
      <div class="sidebar">
         <div class="friends"><i class="fa fa-user"></i> Friends</div>
         <div class="manage-servers"><i class="fa fa-cogs"></i> Manage Servers</div>
         <div class="scrollable-section">
            <div class="dropdown" onclick="toggleDropdown('dm-list')"><i class="fa fa-caret-right"></i> DIRECT MESSAGES</div>
            <div id="dm-list" class="dropdown-channel"></div>

            <div class="dropdown" onclick="toggleDropdown('server-list')"><i class="fa fa-caret-right"></i> SERVERS</div>
            <div id="server-list" class="dropdown-content"></div>



         </div>

         <div class="user-profile-box" id="user-profile-box">
            <div class="user-profile-content">
               <div class="profile" id="profile">
                  <img src="images/loading.gif" alt="Profile" class="profile-pic" id="profile-pic" />
                  <div class="username" id="profile-username"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
               </div>
               <div class="profile-icons">
                  <button class="profile-btn" id="mute-btn"><i class="fa fa-microphone"></i></button>
                  <button class="profile-btn" id="deafen-btn"><i class="fa fa-volume-up"></i></button>
                  <button class="profile-btn" onclick="settings()"><i class="fa fa-cog"></i></button>
               </div>
            </div>
         </div>

         <!-- Profile Window -->
         <div id="profileWindow" class="profile-window">
            <div class="profile-window-content">
               <img src="images/loading.gif" alt="Profile" class="profile-window-pic" id="profile-window-pic" />
               <div class="profile-window-username">
                  <?php echo htmlspecialchars($_SESSION['username']); ?>
                  <i class="fa fa-clone" id="copy-username-btn"></i>
               </div>
               <button class="profile-window-btn" onclick="settings()">Account Settings</button>
               <button class="profile-window-btn" onclick="logoutUser()">Log Out</button>
            </div>
         </div>
      </div>

      <div class="content">
         <div id="friends-section" style="display: none;">
            <div class="friends-header">
               <div class="add-friend-container">
                  <h2 class="friends-title">ADD FRIEND</h2>
                  <p class="friends-subtitle">You can add friends with their Litecord username.</p>
                  <div class="friend-input-container">
                     <input type="text" id="friend-username" placeholder="Enter a Litecord username" spellcheck="false">
                     <button id="add-friend-btn">Send Friend Request</button>
                  </div>
                  <p id="friend-error-message" class="error-message"></p> <!-- Error message -->
               </div>
            </div>

            <div class="friends-sort">
               <button class="sort-button" id="friends-all">All</button>
               <button class="sort-button" id="friends-pending">Pending</button>
            </div>

            <div class="friends-list" id="friends-list"></div>
         </div>

         <div id="manage-servers-section" style="display: none;">
            <div class="manage-servers-header">

               <!-- CREATE SERVER -->
               <div class="add-friend-container">
                  <h2 class="friends-title">CREATE SERVER</h2>
                  <p class="friends-subtitle">Here you can create a new Litecord server.</p>
                  <div class="friend-input-container">
                     <input type="text" id="create-server-name" placeholder="Enter a server name" spellcheck="false">
                     <button id="create-server-btn">Create Server</button>
                  </div>
                  <p id="manage-servers-message" class="error-message"></p>
               </div>

               <!-- DELETE SERVER -->
               <div class="add-friend-container" style="margin-top: 20px;">
                  <h2 class="friends-title">DELETE SERVER</h2>
                  <p class="friends-subtitle">Here you can delete an existing Litecord server.</p>
                  <div class="friend-input-container">
                     <input type="text" id="delete-server-name" placeholder="Enter the server name to delete" spellcheck="false">
                     <button id="delete-server-btn">Delete Server</button>
                  </div>
                  <p id="delete-servers-message" class="error-message"></p>
               </div>
               <!-- Create Channel -->
               <div class="add-friend-container" style="margin-top: 20px;">
                  <h2 class="friends-title">CREATE CHANNEL</h2>
                  <p class="friends-subtitle">Here you can create a new server channel.</p>

                  <div class="friend-input-container">
                     <select id="create-channel-select" class="channel-select">
                        <option>Select a Server</option>
                        <!-- Server options here -->
                     </select>

                     <select id="create-channel-type" class="channel-select">
                        <option>Channel Type</option>
                     </select>

                     <input type="text" class="channel-input-container" id="create-channel-text" placeholder="Enter Channel Name" />
                     <button id="create-channel-btn">Create Channel</button>
                  </div>

                  <p id="create-channels-message" class="error-message"></p>
               </div>

               <!-- Delete Channel -->
               <div class="add-friend-container" style="margin-top: 20px;">
                  <h2 class="friends-title">DELETE CHANNEL</h2>
                  <p class="friends-subtitle">Here you can delete an existing server channel.</p>

                  <div class="friend-input-container">
                     <select id="delete-channel-select" class="channel-select">
                        <option>Select a Server</option>
                        <!-- Server options here -->
                     </select>
                     <input type="text" class="channel-input-container" id="delete-channel-text" placeholder="Enter Channel Name" />
                     <button id="delete-channel-btn">Delete Channel</button>
                  </div>
                  <p id="delete-channels-message" class="error-message"></p>
               </div>

            </div>

            <!-- (rest of your Manage Servers UI…) -->
         </div>

         <div class="channel-header" id="channel-title"><i class="fa fa-hashtag" aria-hidden="true" style="color: #7bca9b"></i> Select a Channel</div>

         <div class="messages" id="message-container"></div>
         <div class="message-input">
            <input type="text" class="message-text" id="messageid" placeholder="Type a message..." />
            <button class="send" id="sendid">
               <i class="fa fa-paper-plane" aria-hidden="true"></i>
            </button>
         </div>
      </div>

      <div class="users">
         <div class="users-header">
            <span>USERS</span>
            <div id="add-user-ui" class="users-header">
               <input type="text" id="add-user-text" placeholder="Add user..." />
               <button id="send-add-user"><i class="fa fa-plus"></i></button>
            </div>
         </div>
         <div class="users-list"></div>
      </div>
   </div>
</body>

</html>