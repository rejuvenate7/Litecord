var currentlySelectedFriend = null;
var channelSelected = null;
var currentlySelectedChannelId = null;
let currentVoiceChannelId = null;

function getCurrentlySelectedFriend() {
   return currentlySelectedFriend;
}

function getCurrentChannelSelected() {
   return channelSelected;
}

function getCurrentlySelectedChannelId() {
   return currentlySelectedChannelId;
}

function toggleDropdown(id) {
   var element = document.getElementById(id);
   var icon = event.currentTarget.querySelector("i");

   if (element.style.display === "block") {
      element.style.display = "none";
      icon.classList.remove("fa-caret-down");
      icon.classList.add("fa-caret-right");
   } else {
      element.style.display = "block";
      icon.classList.remove("fa-caret-right");
      icon.classList.add("fa-caret-down");
   }
}

function loadChannel(channelName, channelId = null, dmId = null) {
   currentlySelectedChannelId = channelId;
   hideFriends();
   hideManageServers();

   const channelTitle = document.getElementById("channel-title");
   channelTitle.innerHTML = `<i class="fa fa-hashtag" style="color: #7bca9b"></i> ${channelName}`;

   // Remove 'selected' class from all channels
   document.querySelectorAll(".channel").forEach((channel) => channel.classList.remove("selected"));

   let selectedChannel = null;
   let type = "dm"; // Default to DM

   if (channelId) {
      selectedChannel = document.querySelector(`.channel[data-channel-id="${channelId}"]`);
      type = "channel";
      fetchServerName(channelId);
   } else if (dmId) {
      selectedChannel = document.querySelector(`.channel[data-dm-id="${dmId}"]`);
      currentlySelectedFriend = dmId;
      document.getElementById("server-name").innerHTML = `Direct Messages`;
   }

   channelSelected = type;

   if (selectedChannel) {
      selectedChannel.classList.add("selected");
   }

   // Load messages dynamically and scroll AFTER they load
   loadMessages(type, channelId ?? dmId, true).then(() => {
      const messageContainer = document.getElementById("message-container");
      messageContainer.scrollTop = messageContainer.scrollHeight;
   });
   // Load users dynamically
   loadUsers(type, channelId ?? dmId);
}

document.addEventListener("DOMContentLoaded", () => {
   const profileBox = document.querySelector(".user-profile-box");
   const profileButton = document.querySelector(".profile");
   const profileWindow = document.getElementById("profileWindow");

   profileButton.addEventListener("click", function (event) {
      event.stopPropagation();

      // Check if profile window is already open
      if (profileWindow.style.display === "block") {
         profileWindow.style.display = "none";
      } else {
         // Adjust position if in call
         const profileBoxHeight = profileBox.offsetHeight;

         console.log(profileBoxHeight);

         if (profileBoxHeight > 68) {
            // User is likely in a call — push window up more
            profileWindow.style.bottom = "144px"; // adjust as needed
         } else {
            // Default position
            profileWindow.style.bottom = "100px";
         }

         profileWindow.style.display = "block";
      }
   });

   // Close when clicking outside
   document.addEventListener("click", function (event) {
      if (!profileWindow.contains(event.target) && !profileBox.contains(event.target)) {
         profileWindow.style.display = "none";
      }
   });
});

function fetchServerName(channelId) {
   fetch("php/get_server_name.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ channel_id: channelId }),
   })
      .then((response) => response.json())
      .then((data) => {
         if (data.server_name) {
            document.getElementById("server-name").innerHTML = `${data.server_name}`;
         } else {
            console.error("Error:", data.error);
         }
      })
      .catch((error) => console.error("Fetch error:", error));
}

function logoutUser() {
   window.location.href = "php/logout.php";
}

function settings() {
   window.location.href = "settings.php";
}

async function loadFriends() {
   const response = await fetch("php/get_friends.php");
   const data = await response.json();

   if (data.status === "success") {
      const dmList = document.getElementById("dm-list");
      dmList.innerHTML = ""; // Clear existing content

      data.friends.forEach((friend) => {
         const dmDiv = document.createElement("div");
         dmDiv.className = "channel";
         dmDiv.setAttribute("data-dm-id", friend.friend_id); // Assign unique DM ID
         dmDiv.innerHTML = `${friend.username}`;

         dmDiv.onclick = () => loadChannel(friend.username, null, friend.friend_id);
         dmList.appendChild(dmDiv);
      });
   } else {
      console.error("Error loading friends:", data.message);
   }
}

async function loadServers() {
   const response = await fetch("php/get_servers.php");
   const data = await response.json();

   if (data.status === "success") {
      const serverList = document.getElementById("server-list");
      serverList.innerHTML = ""; // Clear existing content

      data.servers.forEach((server) => {
         // Create server dropdown
         const serverDiv = document.createElement("div");
         serverDiv.className = "dropdown";
         serverDiv.onclick = () => toggleDropdown(`server-${server.server_id}-channels`);
         serverDiv.innerHTML = `<i class="fa fa-caret-right"></i> ${server.server_name}`;

         // Create channel container
         const channelContainer = document.createElement("div");
         channelContainer.id = `server-${server.server_id}-channels`;
         channelContainer.className = "dropdown-channel";

         // Add channels
         server.channels.forEach((channel) => {
            const channelDiv = document.createElement("div");
            channelDiv.className = "channel";
            channelDiv.setAttribute("data-channel-id", channel.channel_id);

            // Choose icon based on channel type
            let iconClass;
            let iconColor;

            if (channel.type === "voice") {
               iconClass = "fa-volume-up";
               iconColor = "#a6a6a6";
               channelDiv.onclick = async () => {
                  const user_id = await getCurrentUserId();

                  // Prevent joining the same voice channel again
                  if (currentVoiceChannelId === channel.channel_id) return;

                  leaveVoiceChannelWebRTC();

                  // Leave the previous one if needed
                  if (currentVoiceChannelId !== null) {
                     socket.emit("leaveVoiceChannel", {
                        user_id,
                        channel_id: currentVoiceChannelId,
                     });
                  }

                  joinVoiceChannelWebRTC(channel.channel_id);

                  // Track the new one
                  currentVoiceChannelId = channel.channel_id;
               };
            } else {
               iconClass = "fa-hashtag";
               iconColor = "#7bca9b";
               channelDiv.onclick = () => loadChannel(channel.channel_name, channel.channel_id);
               socket.emit("joinChannel", { channel_id: channel.channel_id });
            }

            channelDiv.innerHTML = `<i class="fa ${iconClass}" style="color: ${iconColor}"></i> ${channel.channel_name}`;

            channelContainer.appendChild(channelDiv);
         });

         // Append server and channels to the server list
         serverList.appendChild(serverDiv);
         serverList.appendChild(channelContainer);

         socket.emit("requestVoiceChannelUsers");
      });
   } else {
      console.error("Error loading servers:", data.message);
   }
}

function showVoiceConnected(channelId) {
   const userProfileBox = document.querySelector(".user-profile-box");

   // Remove old voice status in profile box if it exists
   const existingVoice = document.getElementById("voice-status");
   if (existingVoice) existingVoice.remove();

   // === Step 1: Show temporary "Joining..." under the voice channel ===
   const channelDiv = document.querySelector(`.channel[data-channel-id="${channelId}"]`);
   if (channelDiv) {
      const joiningDiv = document.createElement("div");
      joiningDiv.id = `joining-${channelId}`;
      joiningDiv.className = "voice-joining";
      joiningDiv.textContent = "Joining...";
      joiningDiv.style.marginLeft = "25px";
      joiningDiv.style.fontSize = "13px";
      joiningDiv.style.color = "#888";

      channelDiv.insertAdjacentElement("afterend", joiningDiv);

      // === Step 2: After delay, remove "Joining..." and show real voice status ===
      setTimeout(() => {
         //joiningDiv.remove();

         const voiceStatus = document.createElement("div");
         voiceStatus.id = "voice-status";
         voiceStatus.className = "voice-status";

         // Create label with WiFi icon
         const label = document.createElement("span");
         label.className = "voice-status-label";

         const icon = document.createElement("i");
         icon.className = "fa fa-wifi voice-status-icon"; // keep default gray

         const text = document.createElement("span");
         text.textContent = "Voice Connected";
         text.className = "voice-status-text"; // styled green

         label.appendChild(icon);
         label.appendChild(text);

         // Create disconnect button with phone icon
         const disconnectButton = document.createElement("button");
         disconnectButton.innerHTML = `<i class="fa fa-phone"></i>`;
         disconnectButton.className = "disconnect-btn";
         disconnectButton.onclick = () => disconnectFromVoice(channelId);

         voiceStatus.appendChild(label);
         voiceStatus.appendChild(disconnectButton);

         userProfileBox.insertBefore(voiceStatus, userProfileBox.firstChild);
         userProfileBox.style.height = "100px";
      }, 500);
   }
}

async function disconnectFromVoice(channelId) {
   leaveVoiceChannelWebRTC();

   const user_id = await getCurrentUserId();
   socket.emit("leaveVoiceChannel", {
      user_id,
      channel_id: channelId,
   });

   // ✅ Find and remove the voice status UI
   const voiceStatus = document.getElementById("voice-status");
   if (voiceStatus) {
      voiceStatus.remove();
   }

   // ✅ Find and reset the profile box height
   const userProfileBox = document.querySelector(".user-profile-box");
   if (userProfileBox) {
      userProfileBox.style.height = "";
   }

   currentVoiceChannelId = null;

   // ✅ Hide profile window if open
   const profileWindow = document.getElementById("profileWindow");
   if (profileWindow) {
      profileWindow.style.display = "none";
   }
}

// Call the function when the page loads
document.addEventListener("DOMContentLoaded", loadFriends);

// Load servers when the page loads
document.addEventListener("DOMContentLoaded", loadServers);

let lastMessageId = null; // Track the oldest loaded message
let loadingMessages = false; // Prevent multiple fetches

async function loadMessages(type, id, firstLoad = false) {
   if (loadingMessages) return;
   loadingMessages = true;

   // Disable all channel clicks while messages are loading
   document.querySelectorAll(".channel").forEach((channel) => {
      channel.style.pointerEvents = "none";
   });

   const messageContainer = document.getElementById("message-container");

   if (firstLoad) {
      messageContainer.innerHTML = '<div class="loading">Loading messages...</div>';
      lastMessageId = null;
   }

   const response = await fetch(`php/get_messages.php?type=${type}&id=${id}&lastMessageId=${lastMessageId ?? ""}`);
   const data = await response.json();

   //console.log("Server Response:", data);

   if (data.status === "success") {
      const messages = data.messages;

      messageContainer.innerHTML = ""; // Clear previous messages

      if (messages.length === 0) {
         // ✅ No messages found - show "No messages yet"
         let noMessagesDiv = document.getElementById("no-messages-found");

         if (!noMessagesDiv) {
            noMessagesDiv = document.createElement("div");
            noMessagesDiv.id = "no-messages-found";
            noMessagesDiv.textContent = "No messages yet. Send a message!";
            noMessagesDiv.style.textAlign = "center";
            noMessagesDiv.style.marginTop = "20px";
            noMessagesDiv.style.color = "#888";
            messageContainer.appendChild(noMessagesDiv);
         }
      } else {
         messages.forEach((message) => {
            const messageDiv = document.createElement("div");
            messageDiv.classList.add("message");

            const img = document.createElement("img");
            img.alt = message.username;
            img.classList.add("message-profile-pic");

            // If profile_picture is already provided, use it; otherwise, fetch dynamically
            if (message.profile_picture) {
               img.src = message.profile_picture;
            } else {
               img.src = "images/loading.gif"; // Temporary loading image while fetching
               img.dataset.userId = message.sender_id; // Store userId for fetching later
               fetchUserProfilePicture(message.sender_id, img); // Fetch and set correct profile picture
            }

            img.onerror = () => {
               img.src = "images/default.jpg"; // Fallback if image fails to load
            };

            const messageContent = document.createElement("div");
            messageContent.classList.add("message-content");
            messageContent.innerHTML = `<strong>${message.username}</strong> ${message.content}`;

            const messageTimestamp = document.createElement("div");
            messageTimestamp.classList.add("message-timestamp");

            // Format the timestamp
            messageTimestamp.textContent = formatTimestamp(message.timestamp);

            // Append elements
            messageDiv.appendChild(img);
            messageDiv.appendChild(messageContent);
            messageDiv.appendChild(messageTimestamp); // Add timestamp

            messageContainer.prepend(messageDiv);
         });
      }

      if (messages.length > 0) {
         lastMessageId = messages[messages.length - 1].id;
      }
   } else {
      if (data.message == "Invalid session") {
         messageContainer.innerHTML = '<div class="loading">Invalid session. This happens when you have two different accounts logged into multiple tabs.</div>';
      } else {
         messageContainer.innerHTML = '<div class="loading">This conversation does not exist!</div>';
      }
   }

   // Re-enable channel clicks after loading finishes
   document.querySelectorAll(".channel").forEach((channel) => {
      channel.style.pointerEvents = "auto";
   });

   loadingMessages = false;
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

async function loadUsers(type, id) {
   const usersList = document.querySelector(".users-list");
   usersList.innerHTML = "<div class='loading'>Loading users...</div>";

   const addUserUI = document.getElementById("add-user-ui");
   if (addUserUI) {
      if (getCurrentChannelSelected() === "channel") {
         addUserUI.style.display = "flex";
      } else {
         addUserUI.style.display = "none";
      }
   }

   try {
      const response = await fetch(`php/get_users.php?type=${type}&id=${id}`);
      const data = await response.json();

      //console.log("User API Response:", data); // Debugging output

      if (data.status === "success") {
         usersList.innerHTML = "";
         data.users.forEach((user) => {
            const userEntry = document.createElement("div");
            userEntry.classList.add("user-entry");

            const statusIcon = document.createElement("i");
            statusIcon.classList.add("fa", "fa-circle", "fa-1x");
            statusIcon.style.color = "gray"; // Placeholder for online status

            const userName = document.createElement("div");
            userName.classList.add("user");
            userName.textContent = user.username;

            userEntry.appendChild(statusIcon);
            userEntry.appendChild(userName);
            usersList.appendChild(userEntry);
         });

         if (data.users.length === 0) {
            usersList.innerHTML = "<div class='no-users'>No users in this chat.</div>";
         }
      } else {
         usersList.innerHTML = `<div class='error'>Error: ${data.message}</div>`;
      }
   } catch (error) {
      console.error("Fetch error:", error);
      usersList.innerHTML = "<div class='error'>Failed to load users.</div>";
   }
}

var friendsMenuActive = false;
var manageServersActive = false;

document.addEventListener("DOMContentLoaded", function () {
   let messageInput = [];

   if (!friendsMenuActive) {
      messageInput = document.getElementById("messageid");
   } else {
      messageInput = document.getElementById("friend-username");
   }
   const addUserInput = document.getElementById("add-user-text");
   const searchBar = document.getElementById("searchid");
   const sendButton = document.getElementById("sendid");

   // Focus input when typing anywhere
   document.addEventListener("keydown", function (event) {
      if (friendsMenuActive) {
         messageInput = document.getElementById("friend-username");
      } else if (manageServersActive) {
         messageInput = document.getElementById("create-server-name");
      } else {
         messageInput = document.getElementById("messageid");
      }
      // Ignore if already focused on input, textarea, or pressing Ctrl/Alt/Meta keys
      if (document.activeElement === messageInput || document.activeElement === addUserInput || document.activeElement === searchBar || event.ctrlKey || event.altKey || event.metaKey) {
         return;
      }

      // Focus input and add the typed key (only if it's a normal character)
      if (event.key.length === 1) {
         // messageInput.focus();
         // messageInput.value += event.key;
         //event.preventDefault(); // Prevent unintended actions
      }
   });

   // Send message when pressing Enter
   document.addEventListener("keydown", function (event) {
      if (friendsMenuActive) return;

      if (event.key === "Enter" && !event.shiftKey) {
         event.preventDefault(); // Prevent new lines in input

         // Check if input is not empty before sending
         if (messageInput.value.trim() !== "") {
            sendMessage();
            messageInput.value = "";
         }
      }
   });

   if (sendButton) {
      sendButton.addEventListener("click", function (event) {
         event.preventDefault();

         if (messageInput.value.trim() !== "") {
            sendMessage();
            messageInput.value = "";
         }
      });
   }

   // Handle Enter key on search
   searchBar.addEventListener("keydown", function (event) {
      if (event.key === "Enter") {
         event.preventDefault(); // Prevent page reload

         const searchQuery = searchBar.value.trim().toLowerCase();

         if (searchQuery !== "") {
            searchMessages(searchQuery);
         } else if (searchQuery == "") {
            loadMessages("channel", getCurrentlySelectedChannelId(), true).then(() => {
               const messageContainer = document.getElementById("message-container");
               messageContainer.scrollTop = messageContainer.scrollHeight;
            });
         }
      }
   });
});

function searchMessages(query) {
   const messageContainer = document.getElementById("message-container");
   const messages = messageContainer.querySelectorAll(".message");

   let found = false; // Track if any match is found

   messages.forEach((message) => {
      const content = message.querySelector(".message-content");
      const text = content.innerText.toLowerCase();

      if (text.includes(query)) {
         message.style.display = "flex"; // Show matching
         message.style.backgroundColor = "#e0f7fa"; // Optional: light highlight
         found = true;
      } else {
         message.style.display = "none"; // Hide non-matching
         message.style.backgroundColor = ""; // Reset background
      }
   });

   // If no matches were found, display "No messages found"
   let noMessagesDiv = document.getElementById("no-messages-found");

   if (!found) {
      if (!noMessagesDiv) {
         noMessagesDiv = document.createElement("div");
         noMessagesDiv.id = "no-messages-found";
         noMessagesDiv.textContent = "No messages found.";
         noMessagesDiv.style.textAlign = "center";
         noMessagesDiv.style.marginTop = "20px";
         noMessagesDiv.style.color = "#888";
         messageContainer.appendChild(noMessagesDiv);
      }
   } else {
      // Remove "No messages found" if it was previously shown
      if (noMessagesDiv) {
         noMessagesDiv.remove();
      }
   }
}

document.addEventListener("DOMContentLoaded", async function () {
   const friendsButton = document.querySelector(".friends");
   const messageContainer = document.querySelector(".messages");
   const userList = document.querySelector(".users");
   const channelHeader = document.querySelector(".channel-header");
   const messageInput = document.querySelector(".message-input");

   const filterButtons = document.querySelectorAll(".friends-sort button"); // Select all buttons inside .friends-sort
   const friendsList = document.getElementById("friends-section");

   const serverName = document.getElementById("server-name");
   const searchBar = document.getElementById("search-bar");

   async function showFriendsMenu() {
      if (manageServersActive) {
         hideManageServers();
         manageServersActive = false;
      }
      // Hide the message container, user list, input field, and channel header
      messageContainer.style.display = "none";
      userList.style.display = "none";
      messageInput.style.display = "none";
      channelHeader.style.display = "none";
      serverName.style.display = "none";
      searchBar.style.display = "none";

      friendsButton.style.backgroundColor = "white";
      friendsButton.classList.add("selected"); // Add a class instead of changing text color

      // Remove 'selected' class from all channels
      document.querySelectorAll(".channel").forEach((channel) => channel.classList.remove("selected"));

      // Show the Friends List section
      friendsList.style.display = "block";

      friendsMenuActive = true;

      await displayFriendsList();
   }

   friendsButton.addEventListener("click", showFriendsMenu);

   const allFriends = document.getElementById("friends-all");

   allFriends.classList.add("selected");

   // Add event listeners for Online, All, and Pending buttons
   filterButtons.forEach((button) => {
      button.addEventListener("click", function () {
         // Remove "selected" class from all filter buttons
         filterButtons.forEach((btn) => btn.classList.remove("selected"));

         // Add "selected" class to the clicked button
         button.classList.add("selected");
      });
   });

   await showFriendsMenu();
});

async function displayFriendsList() {
   const friendsContainer = document.getElementById("friends-list");
   friendsContainer.innerHTML = "Loading friends...";

   try {
      const response = await fetch("php/get_friends.php");
      const data = await response.json();

      if (data.status !== "success") {
         console.error("Error loading friends:", data.message);
         friendsContainer.innerHTML = "<div class='error'>Failed to load friends.</div>";
         return;
      }

      const friends = data.friends;

      // Clear loading message before appending content
      friendsContainer.innerHTML = "";

      if (friends.length == 0) {
         friendsContainer.innerHTML = "No friends yet. Add a friend for them to show up here!";
      }

      // Render each friend immediately since profile pictures are preloaded
      friends.forEach((friend) => {
         // Create friend row container
         const friendRow = document.createElement("div");
         friendRow.className = "friend-row";

         // Profile picture container
         const profileContainer = document.createElement("div");
         profileContainer.className = "profile-container";

         const profilePic = document.createElement("img");
         profilePic.className = "profile-pic";
         profilePic.src = friend.profile_picture;
         profilePic.alt = friend.username;

         // Status indicator dot
         const statusDot = document.createElement("span");
         statusDot.className = "status-dot";
         statusDot.style.backgroundColor = "#a0a0a0"; // Set based on online status

         profileContainer.appendChild(profilePic);
         //profileContainer.appendChild(statusDot);

         // Username
         const username = document.createElement("span");
         username.className = "friend-username";
         username.textContent = friend.username;

         // Action buttons
         const actions = document.createElement("div");
         actions.className = "friend-actions";

         // Message button
         const messageBtn = document.createElement("button");
         messageBtn.className = "friend-btn message-btn";
         messageBtn.innerHTML = '<i class="fa fa-comment"></i>';
         messageBtn.onclick = () => loadChannel(friend.username, null, friend.friend_id);

         // Call button
         const callBtn = document.createElement("button");
         callBtn.className = "friend-btn call-btn";
         callBtn.innerHTML = '<i class="fa fa-phone"></i>';

         // Remove friend button
         const removeBtn = document.createElement("button");
         removeBtn.className = "friend-btn remove-btn";
         removeBtn.innerHTML = '<i class="fa fa-minus-circle"></i>';
         removeBtn.onclick = async () => {
            const response = await removeFriends(await getCurrentUsername(), friend.username);
            if (response.status === "success") {
               await displayFriendsList(); // Refresh the friends list
               await loadFriends();
            } else {
               console.error(response.message);
            }
         };

         actions.appendChild(messageBtn);
         //actions.appendChild(callBtn);
         actions.appendChild(removeBtn);

         // Append elements to friend row
         friendRow.appendChild(profileContainer);
         friendRow.appendChild(username);
         friendRow.appendChild(actions);

         // Append to friends list container
         friendsContainer.appendChild(friendRow);
      });
   } catch (error) {
      console.error("Fetch error:", error);
      friendsContainer.innerHTML = "<div class='error'>Failed to load friends.</div>";
   }
}

function hideFriends() {
   if (friendsMenuActive) {
      const friendsButton = document.querySelector(".friends");
      const messageContainer = document.querySelector(".messages");
      const userList = document.querySelector(".users");
      const channelHeader = document.querySelector(".channel-header");
      const messageInput = document.querySelector(".message-input");
      const serverName = document.getElementById("server-name");
      const searchBar = document.getElementById("search-bar");

      // Show message container, user list, and input field
      messageContainer.style.display = "block";
      userList.style.display = "block";
      messageInput.style.display = "flex"; // Ensure flex for input alignment
      channelHeader.style.display = "block";
      serverName.style.display = "flex";
      searchBar.style.display = "flex";

      // Hide the friends list
      const friendsList = document.getElementById("friends-section");
      if (friendsList) {
         friendsList.style.display = "none";
      }

      friendsButton.style.backgroundColor = "";
      friendsButton.classList.remove("selected");
      friendsMenuActive = false;
   }
}

// Function to load and set the profile picture securely
async function loadProfilePicture() {
   const userId = await getCurrentUserId();

   if (!userId) {
      console.error("Could not retrieve user ID.");
      return;
   }

   try {
      const profilePicUrl = await getProfilePicture(userId);
      document.getElementById("profile-pic").src = profilePicUrl;
      document.getElementById("profile-window-pic").src = profilePicUrl;
   } catch (error) {
      console.error("Error loading profile picture:", error);
   }
}

// Run when the DOM is fully loaded
document.addEventListener("DOMContentLoaded", loadProfilePicture);

document.addEventListener("DOMContentLoaded", () => {
   const addFriendBtn = document.getElementById("add-friend-btn");
   const friendUsernameInput = document.getElementById("friend-username");
   const errorMessage = document.getElementById("friend-error-message");

   if (addFriendBtn) {
      addFriendBtn.addEventListener("click", async () => {
         errorMessage.textContent = ""; // Clear previous error messages
         errorMessage.style.display = "none";

         const friendUsername = friendUsernameInput.value.trim();
         const currentUser = await getCurrentUsername(); // Fetch current username

         console.log(currentUser);
         if (!friendUsername) {
            showError("Please enter a username.");
            return;
         }

         const response = await sendFriendRequest(currentUser, friendUsername);

         if (response.status !== "success") {
            showError(response.message || "Failed to send friend request.");
         } else {
            errorMessage.style.color = "green";
            errorMessage.textContent = "Friend request sent successfully!";
            errorMessage.style.display = "block";
            friendUsernameInput.value = ""; // Clear input after success
         }
      });
   } else {
      console.error("Error: 'add-friend-btn' not found in the DOM.");
   }

   function showError(message) {
      errorMessage.style.color = "red";
      errorMessage.textContent = message;
      errorMessage.style.display = "block";
   }
});

async function displayPendingRequests() {
   const friendsContainer = document.getElementById("friends-list");
   friendsContainer.innerHTML = "Loading pending requests...";

   try {
      const response = await fetch("php/get_pending_requests.php");
      const data = await response.json();

      if (data.status !== "success") {
         console.error("Error loading pending requests:", data.message);
         friendsContainer.innerHTML = "<div class='error'>Failed to load pending requests.</div>";
         return;
      }

      const pendingRequests = data.pending_requests;

      // Clear loading message before appending content
      friendsContainer.innerHTML = "";

      if (pendingRequests.length == 0) {
         friendsContainer.innerHTML = "No pending friend requests!";
      }

      // Render each pending request
      pendingRequests.forEach((request) => {
         // Create request row container
         const requestRow = document.createElement("div");
         requestRow.className = "friend-row";

         // Profile picture container
         const profileContainer = document.createElement("div");
         profileContainer.className = "profile-container";

         const profilePic = document.createElement("img");
         profilePic.className = "profile-pic";
         profilePic.src = request.profile_picture;
         profilePic.alt = request.username;

         profileContainer.appendChild(profilePic);

         // Username
         const username = document.createElement("span");
         username.className = "friend-username";
         username.textContent = request.username;

         // Action buttons (Accept & Reject)
         const actions = document.createElement("div");
         actions.className = "friend-actions";

         const acceptBtn = document.createElement("button");
         acceptBtn.className = "friend-btn accept-btn";
         acceptBtn.innerHTML = '<i class="fa fa-check"></i>';
         //acceptBtn.onclick = () => handleFriendRequest(request.request_id, "accepted");

         acceptBtn.onclick = async () => {
            const response = await handleFriendRequest(request.request_id, "accepted");

            if (response.status === "success") {
               await loadFriends(); // Reload the friends list only if request was successful
            } else {
               console.error("Error accepting friend request:", response.message);
            }
         };

         const rejectBtn = document.createElement("button");
         rejectBtn.className = "friend-btn reject-btn";
         rejectBtn.innerHTML = '<i class="fa fa-times"></i>';
         //rejectBtn.onclick = () => handleFriendRequest(request.request_id, "declined");

         rejectBtn.onclick = async () => {
            const response = await handleFriendRequest(request.request_id, "declined");

            if (response.status === "success") {
               await loadFriends(); // Reload the friends list only if request was successful
            } else {
               console.error("Error rejecting friend request:", response.message);
            }
         };

         actions.appendChild(acceptBtn);
         actions.appendChild(rejectBtn);

         // Append elements to request row
         requestRow.appendChild(profileContainer);
         requestRow.appendChild(username);
         requestRow.appendChild(actions);

         // Append to friends list container
         friendsContainer.appendChild(requestRow);
      });
   } catch (error) {
      console.error("Fetch error:", error);
      friendsContainer.innerHTML = "<div class='error'>Failed to load pending requests.</div>";
   }
}

document.addEventListener("DOMContentLoaded", () => {
   const buttons = document.querySelectorAll(".sort-button"); // Select all sorting buttons

   function disableButtons() {
      buttons.forEach((btn) => (btn.style.pointerEvents = "none")); // Disable all buttons
   }

   function enableButtons() {
      buttons.forEach((btn) => (btn.style.pointerEvents = "auto")); // Re-enable buttons
   }

   const pendingButton = document.getElementById("friends-pending");
   if (pendingButton) {
      pendingButton.addEventListener("click", async () => {
         disableButtons();
         await displayPendingRequests();
         enableButtons();
      });
   }

   const allButton = document.getElementById("friends-all");
   if (allButton) {
      allButton.addEventListener("click", async () => {
         disableButtons();
         await displayFriendsList();
         enableButtons();
      });
   }
});

document.addEventListener("DOMContentLoaded", () => {
   const toggleBtn = document.getElementById("add-user-toggle");
   const inputContainer = document.getElementById("add-user-input");
   const sendBtn = document.getElementById("send-add-user");
   const inputField = document.getElementById("add-user-text");

   sendBtn.addEventListener("click", async () => {
      const username = inputField.value.trim();
      if (!username) return;

      try {
         const userId = await getUserId(username);
         if (!userId || isNaN(userId)) {
            inputField.value = "";
            return;
         }

         const channelId = getCurrentlySelectedChannelId();
         const serverId = await getServerIdFromChannel(channelId);

         if (!serverId) {
            console.error("Unable to determine server ID");
            return;
         }

         await addUserToServer(userId, serverId);
         loadUsers("channel", channelId);
         console.log(`Added user ${userId} to server ${serverId}`);
         inputField.value = "";
      } catch (err) {
         console.error("Failed to add user:", err);
      }
   });
});

document.addEventListener("DOMContentLoaded", async function () {
   const friendsButton = document.querySelector(".friends");
   const manageServers = document.querySelector(".manage-servers");
   const messageContainer = document.querySelector(".messages");
   const userList = document.querySelector(".users");
   const channelHeader = document.querySelector(".channel-header");
   const messageInput = document.querySelector(".message-input");

   const serverName = document.getElementById("server-name");
   const searchBar = document.getElementById("search-bar");

   const manageSection = document.getElementById("manage-servers-section");

   async function showManageServersMenu() {
      if (friendsMenuActive) {
         hideFriends();
         friendsMenuActive = false;
      }
      // Hide the message container, user list, input field, and channel header
      messageContainer.style.display = "none";
      userList.style.display = "none";
      messageInput.style.display = "none";
      channelHeader.style.display = "none";
      serverName.style.display = "none";
      searchBar.style.display = "none";

      manageServers.style.backgroundColor = "white";
      manageServers.classList.add("selected"); // Add a class instead of changing text color

      // Remove 'selected' class from all channels
      document.querySelectorAll(".channel").forEach((channel) => channel.classList.remove("selected"));

      // Show the Friends List section
      manageSection.style.display = "block";

      manageServersActive = true;
   }

   manageServers.addEventListener("click", showManageServersMenu);
});

function hideManageServers() {
   if (manageServersActive) {
      const manageServersButton = document.querySelector(".manage-servers");
      const messageContainer = document.querySelector(".messages");
      const userList = document.querySelector(".users");
      const channelHeader = document.querySelector(".channel-header");
      const messageInput = document.querySelector(".message-input");
      const serverName = document.getElementById("server-name");
      const searchBar = document.getElementById("search-bar");
      const manageSection = document.getElementById("manage-servers-section");

      // Show message container, user list, and input field
      messageContainer.style.display = "block";
      userList.style.display = "block";
      messageInput.style.display = "flex"; // Ensure flex for input alignment
      channelHeader.style.display = "block";
      serverName.style.display = "flex";
      searchBar.style.display = "flex";

      manageSection.style.display = "none";

      manageServersButton.style.backgroundColor = "";
      manageServersButton.classList.remove("selected");
      manageServersActive = false;
   }
}

document.addEventListener("DOMContentLoaded", () => {
   const createserverbtn = document.getElementById("create-server-btn");
   const createservername = document.getElementById("create-server-name");
   const errorMessage = document.getElementById("manage-servers-message");

   if (createserverbtn) {
      createserverbtn.addEventListener("click", async () => {
         errorMessage.textContent = ""; // Clear previous error messages
         errorMessage.style.display = "none";

         const friendUsername = createservername.value.trim();
         const currentUser = await getCurrentUsername(); // Fetch current username

         console.log(currentUser);
         if (!friendUsername) {
            showError("Please enter a server name.");
            return;
         }

         const response = await createServer(await getUserId(currentUser), friendUsername);

         if (response.status !== "success") {
            showError(response.message || "Failed to create server.");
         } else {
            const newServerId = response.serverId;
            await addUserToServer(await getUserId(currentUser), newServerId);
            await createChannel(newServerId, "general", "text");
            await createChannel(newServerId, "vc", "voice");
            loadServers();

            errorMessage.style.color = "green";
            errorMessage.textContent = "Server created successfully!";
            errorMessage.style.display = "block";
            createservername.value = ""; // Clear input after success
         }
      });
   } else {
      console.error("Error: not found in the DOM.");
   }

   function showError(message) {
      errorMessage.style.color = "red";
      errorMessage.textContent = message;
      errorMessage.style.display = "block";
   }
});

document.addEventListener("DOMContentLoaded", () => {
   const deleteServerBtn = document.getElementById("delete-server-btn");
   const deleteServerName = document.getElementById("delete-server-name");
   const errorMessage = document.getElementById("delete-servers-message");

   if (deleteServerBtn) {
      deleteServerBtn.addEventListener("click", async () => {
         errorMessage.textContent = ""; // Clear previous error messages
         errorMessage.style.display = "none";

         const serverName = deleteServerName.value.trim();
         const currentUser = await getCurrentUsername(); // Fetch current username

         if (!serverName) {
            showError("Please enter a server name to delete.");
            return;
         }

         const userId = await getUserId(currentUser);

         if (!serverName) {
            showError("Server not found or you do not have permission.");
            return;
         }

         const response = await deleteServer(userId, serverName);

         if (response.status !== "success") {
            showError(response.message || "Failed to delete server.");
         } else {
            errorMessage.style.color = "green";
            errorMessage.textContent = "Server deleted successfully!";
            errorMessage.style.display = "block";
            deleteServerName.value = ""; // Clear input after success

            loadServers();
         }
      });
   } else {
      console.error("Delete Server button not found in the DOM.");
   }

   function showError(message) {
      errorMessage.style.color = "red";
      errorMessage.textContent = message;
      errorMessage.style.display = "block";
   }
});

document.addEventListener("DOMContentLoaded", async () => {
   // Fetch and populate the dropdowns
   try {
      const response = await getOwnedServers();
      if (response.status === "success" && Array.isArray(response.servers)) {
         populateServerDropdowns(response.servers);
      } else {
         console.error("Failed to fetch owned servers:", response.message || "Unknown error.");
      }
   } catch (error) {
      console.error("Error fetching owned servers:", error);
   }

   const createButton = document.getElementById("create-channel-btn");
   const deleteButton = document.getElementById("delete-channel-btn");
   const errorMessage1 = document.getElementById("create-channels-message");
   const errorMessage2 = document.getElementById("delete-channels-message");

   if (createButton) {
      createButton.addEventListener("click", async () => {
         const selectedServerName = document.getElementById("create-channel-select").value;
         const channelName = document.getElementById("create-channel-text").value.trim();
         const channelType = document.getElementById("create-channel-type").value; // ✅ New: get type from dropdown

         if (!selectedServerName || !channelName || !channelType) {
            errorMessage1.style.color = "red";
            errorMessage1.textContent = "Select all fields.";
            errorMessage1.style.display = "block";
            return;
         }

         const serverId = await getServerIdFromName(selectedServerName);
         if (!serverId) {
            console.error("Failed to find server ID for selected server name.");
            return;
         }

         const response = await createChannel(serverId, channelName, channelType); // ✅ Use selected type!

         if (response.status !== "success") {
            errorMessage1.style.color = "red";
            errorMessage1.textContent = "Failed to create channel.";
            errorMessage1.style.display = "block";
         } else {
            errorMessage1.style.color = "green";
            errorMessage1.textContent = "Channel created successfully!";
            errorMessage1.style.display = "block";

            document.getElementById("create-channel-text").value = ""; // Clear input

            loadServers(); // Refresh servers
         }
      });
   }

   if (deleteButton) {
      deleteButton.addEventListener("click", async () => {
         const selectedServerName = document.getElementById("delete-channel-select").value;
         const channelName = document.getElementById("delete-channel-text").value.trim(); // Second input

         if (!selectedServerName || !channelName) {
            errorMessage2.style.color = "red";
            errorMessage2.textContent = "Select all fields.";
            errorMessage2.style.display = "block";
            return;
         }

         const serverId = await getServerIdFromName(selectedServerName);
         if (!serverId) {
            console.error("Failed to find server ID for selected server name.");
            return;
         }

         const response = await deleteChannel(serverId, channelName); //  Delete the channel

         if (response.status !== "success") {
            errorMessage2.style.color = "red";
            errorMessage2.textContent = "Failed to delete channel.";
            errorMessage2.style.display = "block";
         } else {
            errorMessage2.style.color = "green";
            errorMessage2.textContent = "Channel deleted successfully!";
            errorMessage2.style.display = "block";
            document.getElementById("delete-channel-text").value = ""; // Clear input after success

            loadServers();
         }
      });
   }
});

// Map server names to their IDs after fetching
let serverNameToIdMap = {};

function populateServerDropdowns(servers) {
   const createSelect = document.getElementById("create-channel-select");
   const deleteSelect = document.getElementById("delete-channel-select");
   const createTypeSelect = document.getElementById("create-channel-type"); // ✅ Get the channel type dropdown

   servers.forEach((server) => {
      serverNameToIdMap[server.name] = server.id; //  Save mapping

      const option1 = document.createElement("option");
      option1.value = server.name;
      option1.textContent = server.name;
      createSelect.appendChild(option1);

      const option2 = document.createElement("option");
      option2.value = server.name;
      option2.textContent = server.name;
      deleteSelect.appendChild(option2);
   });

   const textOption = document.createElement("option");
   textOption.value = "text";
   textOption.textContent = "Text";
   createTypeSelect.appendChild(textOption);

   const voiceOption = document.createElement("option");
   voiceOption.value = "voice";
   voiceOption.textContent = "Voice";
   createTypeSelect.appendChild(voiceOption);
}

// Helper: get server ID from selected server name
async function getServerIdFromName(serverName) {
   return serverNameToIdMap[serverName] || null;
}
