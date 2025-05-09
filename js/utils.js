// Function to register a new user
async function registerUser(username, password, profilePicture) {
   const response = await fetch("php/register_user.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ username, password, profilePicture }),
   });
   return response.json();
}

// Function to add a friend
async function addFriend(userId, friendId) {
   const response = await fetch("php/add_friend.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ userId, friendId }),
   });
   return response.json();
}

// use this for adding two friends with usernames
async function addFriends(username1, username2) {
   try {
      const userId1 = await getUserId(username1);
      const userId2 = await getUserId(username2);

      console.log(userId1);
      console.log(userId2);

      await addFriend(userId1, userId2); // Now both IDs are resolved before passing them
      await createPrivateConversation(userId1, userId2);
   } catch (error) {
      console.error("Error:", error);
   }
}

// Function to send a friend request
async function sendFriendRequest(senderUsername, recipientUsername) {
   try {
      // Convert usernames to user IDs
      const senderId = await getUserId(senderUsername);
      const recipientId = await getUserId(recipientUsername);
      console.log(senderId + " " + recipientId);

      if (!senderId || !recipientId) {
         return { status: "error", message: "Invalid username. Please try again." };
      }

      const response = await fetch("php/send_friend_request.php", {
         method: "POST",
         headers: {
            "Content-Type": "application/json",
         },
         body: JSON.stringify({
            senderId: senderId,
            recipientId: recipientId,
         }),
      });

      const data = await response.json();
      return data; // Return the response so the calling function can handle it
   } catch (error) {
      console.error("Error sending friend request:", error);
      return { status: "error", message: "Failed to send friend request. Please try again." };
   }
}

async function addUserToServer(userId, serverId) {
   const response = await fetch("php/add_user_to_server.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ userId, serverId }),
   });

   return response.json();
}

// Function to create a new server
async function createServer(ownerId, serverName) {
   const response = await fetch("php/create_server.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ ownerId, serverName }),
   });
   return response.json();
}
// Function to delete a new server
async function deleteServer(ownerId, serverName) {
   const response = await fetch("php/deleteserver.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ ownerId, serverName }),
   });
   return response.json();
}
// Function to create a new channel in a server
async function createChannel(serverId, channelName, type) {
   const response = await fetch("php/create_channel.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ serverId, channelName, type }),
   });
   return response.json();
}

async function deleteChannel(serverId, channelName) {
   const response = await fetch("php/delete_channel.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ serverId, channelName }), // ✅ No type anymore
   });
   return response.json();
}

async function getOwnedServers() {
   const response = await fetch("php/get_owned_servers_only.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
   });

   if (!response.ok) {
      throw new Error(`Server responded with ${response.status}`);
   }

   return response.json();
}

// Function to create a private conversation between two users
async function createPrivateConversation(userId1, userId2) {
   const response = await fetch("php/create_private_conversation.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ userId1, userId2 }),
   });
   return response.json();
}

// Function to send a private message
async function sendPrivateMessage(senderId, recipientId, content) {
   const response = await fetch("http://localhost/sp25_p2_t4/php/send_message.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ senderId, recipientId, content, type: "private" }),
   });
   return response.json();
}

// Function to send a message in a channel
async function sendChannelMessage(senderId, channelId, content) {
   const response = await fetch("http://localhost/sp25_p2_t4/php/send_message.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ senderId, channelId, content, type: "channel" }),
   });
   return response.json();
}

// get user id from username
async function getUserId(username) {
   const response = await fetch("php/get_user_id.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ username }),
   });

   if (!response.ok) {
      throw new Error("Network response was not ok");
   }

   const userId = await response.text(); // Expecting plain integer as text
   return parseInt(userId, 10); // Convert the response to an integer
}

async function getUsername(user_id) {
   const response = await fetch("php/get_username.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ user_id }),
   });

   if (!response.ok) {
      throw new Error("Network response was not ok");
   }

   const username = await response.text(); // Expecting plain integer as text
   return username;
}

async function getServerName(channel_id) {
   const response = await fetch("php/get_server_name.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ channel_id }),
   });

   if (!response.ok) {
      throw new Error("Network response was not ok");
   }

   const username = await response.text(); // Expecting plain integer as text
   return username;
}

// Function to create a private conversation between two users
async function getPrivateConversationId(user1_id, user2_id) {
   try {
      const response = await fetch("php/get_private_conversation_id.php", {
         method: "POST",
         headers: { "Content-Type": "application/json" },
         body: JSON.stringify({ user1_id, user2_id }),
      });

      if (!response.ok) {
         throw new Error(`HTTP error! Status: ${response.status}`);
      }

      // Read response only once
      const text = await response.text();
      console.log("Raw response from server:", text);

      let data;
      try {
         data = JSON.parse(text); // Attempt to parse as JSON
      } catch (e) {
         console.error("Response is not valid JSON:", text);
         return null;
      }

      if (data.status === "success" && data.conversation_id) {
         return parseInt(data.conversation_id, 10);
      } else {
         console.error("Conversation not found:", data.message);
         return null;
      }
   } catch (error) {
      console.error("Error fetching conversation ID:", error);
      return null;
   }
}

// Function to upload profile picture
async function uploadProfilePicture(file) {
   const formData = new FormData();
   formData.append("profile_picture", file);

   const response = await fetch("php/upload_profile_picture.php", {
      method: "POST",
      body: formData,
   });

   return response.json();
}

// Function to get a user's profile picture
async function getProfilePicture(userId) {
   try {
      const response = await fetch("php/get_profile_picture.php", {
         method: "POST",
         headers: { "Content-Type": "application/json" },
         body: JSON.stringify({ userId }),
      });

      const data = await response.json();

      if (data.status === "success" && data.profile_picture) {
         return data.profile_picture;
      } else {
         return "images/default.jpg"; // Default image if no profile picture
      }
   } catch (error) {
      console.error("Error retrieving profile picture:", error);
      return "images/default.jpg"; // Fallback if an error occurs
   }
}

// Function to fetch the current user's ID securely
async function getCurrentUserId() {
   try {
      const response = await fetch("php/get_user_session.php");
      const data = await response.json();

      if (data.status === "success") {
         return data.user_id;
      } else {
         console.error("Error fetching user ID:", data.message);
         return null;
      }
   } catch (error) {
      console.error("Network error while fetching user ID:", error);
      return null;
   }
}

async function getCurrentUsername() {
   const response = await fetch("php/get_user_session.php");
   const data = await response.json();
   return data.status === "success" ? data.username : null;
}

async function handleFriendRequest(requestId, action) {
   try {
      const response = await fetch("php/handle_friend_request.php", {
         method: "POST",
         headers: { "Content-Type": "application/json" },
         body: JSON.stringify({ requestId, action }),
      });

      const data = await response.json();

      if (!data || typeof data !== "object") {
         throw new Error("Invalid server response");
      }

      if (data.status === "success" && action === "accepted") {
         await addFriends(data.senderUsername, data.receiverUsername);
      }
      displayPendingRequests();

      return data; // Return the valid response
   } catch (error) {
      console.error("Network error:", error);
      return { status: "error", message: "Failed to process request." };
   }
}

// Function to remove friends and delete their private conversation
async function removeFriends(username1, username2) {
   try {
      // Convert usernames to user IDs
      const userId1 = await getUserId(username1);
      const userId2 = await getUserId(username2);

      if (!userId1 || !userId2) {
         console.error("Error: One or both users not found.");
         return { status: "error", message: "Invalid users." };
      }

      const response = await fetch("php/remove_friends.php", {
         method: "POST",
         headers: { "Content-Type": "application/json" },
         body: JSON.stringify({ userId1, userId2 }),
      });

      const data = await response.json();
      return data;
   } catch (error) {
      console.error("Error removing friends:", error);
      return { status: "error", message: "Failed to remove friends." };
   }
}

// Function to change a user's password
async function changePassword(currentPassword, newPassword) {
   try {
      const response = await fetch("php/change_password.php", {
         method: "POST",
         headers: { "Content-Type": "application/json" },
         body: JSON.stringify({
            currentPassword: currentPassword,
            newPassword: newPassword,
         }),
      });

      const data = await response.json();
      return data;
   } catch (error) {
      console.error("Error changing password:", error);
      return { status: "error", message: "Failed to change password." };
   }
}

async function getServerIdFromChannel(channelId) {
   const response = await fetch("php/get_server_id.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ channel_id: channelId }),
   });

   const data = await response.json();
   return data.server_id || null;
}

if (typeof module !== "undefined" && module.exports) {
   module.exports = { sendPrivateMessage, getUsername, sendChannelMessage };
}
