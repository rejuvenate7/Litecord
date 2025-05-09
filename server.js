const express = require("express");
const http = require("http");
const socketIo = require("socket.io");
const mysql = require("mysql2");
const { sendPrivateMessage, getUsername, sendChannelMessage } = require("./js/utils");

const app = express();
const server = http.createServer(app);
const io = socketIo(server, { cors: { origin: "*" } });

const db = mysql.createConnection({
   host: "localhost",
   user: "root",
   password: "",
   database: "discord_app",
});

db.connect((err) => {
   if (err) throw err;
   console.log("Database connected!");
});

const users = {}; // Map to store userId -> socketId

const voiceChannelUsers = {}; // Map channel_id -> Set of user IDs
const socketToVoiceChannel = {}; // Map socket.id -> channel_id
const socketToUserId = {}; // Map socket.id -> user_id

io.on("connection", (socket) => {
   console.log("User connected:", socket.id);

   socket.on("registerUser", (user_id) => {
      if (!users[user_id]) {
         users[user_id] = [];
      }
      users[user_id].push(socket.id); // Add new socket ID to the array
      console.log(`User ${user_id} registered with socket ID: ${socket.id}`);
   });
   socket.on("sendPrivateMessage", (data) => {
      const { sender_username, user_id, recipient_id, message } = data;
      console.log(sender_username + " " + user_id + " " + recipient_id + " " + message);
      sendPrivateMessage(user_id, recipient_id, message);

      // Send message to **all** sockets of the recipient
      if (users[recipient_id]) {
         users[recipient_id].forEach((socketId) => {
            io.to(socketId).emit("receivePrivateMessage", {
               sender_id: user_id,
               recipient_id: recipient_id,
               sender_username,
               message,
            });
         });
         console.log(`Message sent to all sockets of recipient ${recipient_id}`);
      } else {
         console.log(`Recipient ${recipient_id} is offline.`);
      }

      // Send message to **other tabs** of the sender, but NOT to the originating socket
      if (users[user_id]) {
         users[user_id].forEach((socketId) => {
            if (socketId !== socket.id) {
               // Exclude the originating socket
               io.to(socketId).emit("receivePrivateMessage", {
                  sender_id: user_id,
                  recipient_id: recipient_id,
                  sender_username,
                  message,
               });
            }
         });
         console.log(`Message sent to all other sockets of sender ${user_id}`);
      }
   });

   socket.on("sendChannelMessage", (data) => {
      const { sender_username, user_id, channel_id, message } = data;
      console.log(`${sender_username} (${user_id}) sent a message to channel ${channel_id}: ${message}`);

      // Call your function to store the message in the database
      sendChannelMessage(user_id, channel_id, message);

      // Broadcast message to all users in the channel (excluding sender's originating socket)
      socket.broadcast.to(`channel_${channel_id}`).emit("receiveChannelMessage", {
         sender_id: user_id,
         channel_id,
         sender_username,
         message,
      });

      console.log(`Message sent to all sockets in channel ${channel_id}`);

      // Send message to **other tabs** of the sender (but NOT the originating socket)
      if (users[user_id]) {
         users[user_id].forEach((socketId) => {
            if (socketId !== socket.id && !socket.rooms.has(`channel_${channel_id}`)) {
               io.to(socketId).emit("receiveChannelMessage", {
                  sender_id: user_id,
                  channel_id,
                  sender_username,
                  message,
               });
            }
         });
         console.log(`Message sent to all other tabs of sender ${user_id}`);
      }
   });

   socket.on("joinChannel", ({ channel_id }) => {
      socket.join(`channel_${channel_id}`);
      console.log(`Socket ${socket.id} joined channel ${channel_id}`);
   });

   socket.on("leaveChannel", ({ channel_id }) => {
      socket.leave(`channel_${channel_id}`);
      console.log(`Socket ${socket.id} left channel ${channel_id}`);
   });

   socket.on("disconnect", () => {
      // Remove the disconnected socket ID from the user's array
      for (const userId in users) {
         users[userId] = users[userId].filter((id) => id !== socket.id);

         // If user has no more active sockets, remove them from the map
         if (users[userId].length === 0) {
            delete users[userId];
         }
      }
      console.log(`Socket ${socket.id} disconnected.`);

      const user_id = socketToUserId[socket.id];
      const voiceChannelId = socketToVoiceChannel[socket.id];

      if (voiceChannelId && user_id) {
         voiceChannelUsers[voiceChannelId]?.delete(user_id);
         updateVoiceChannelUsers(voiceChannelId);
         delete socketToVoiceChannel[socket.id];
      }
      delete socketToUserId[socket.id];
   });

   socket.on("joinVoiceChannel", ({ user_id, channel_id }) => {
      // Store userId for this socket
      socketToUserId[socket.id] = user_id;
      socketToVoiceChannel[socket.id] = channel_id;

      // Join socket room (optional, useful for broadcasting to just this channel)
      socket.join(`voice_${channel_id}`);
      console.log(`User ${user_id} joined voice channel ${channel_id}`);

      // Add user to voice channel set
      if (!voiceChannelUsers[channel_id]) {
         voiceChannelUsers[channel_id] = new Set();
      }
      voiceChannelUsers[channel_id].add(user_id);

      // Notify new user of all existing peers
      const otherSockets = Array.from(io.sockets.adapter.rooms.get(`voice_${channel_id}`) || []).filter((id) => id !== socket.id);
      socket.emit("webrtc-users-in-channel", otherSockets);

      // Notify all users in the voice channel
      updateVoiceChannelUsers(channel_id);
   });

   socket.on("leaveVoiceChannel", ({ user_id, channel_id }) => {
      console.log(`User ${user_id} left voice channel ${channel_id}`);
      socket.leave(`voice_${channel_id}`);

      // Remove from tracking
      if (voiceChannelUsers[channel_id]) {
         voiceChannelUsers[channel_id].delete(user_id);
         if (voiceChannelUsers[channel_id].size === 0) {
            delete voiceChannelUsers[channel_id];
         }
      }

      delete socketToVoiceChannel[socket.id];

      updateVoiceChannelUsers(channel_id);
   });

   socket.on("requestVoiceChannelUsers", () => {
      for (const channel_id in voiceChannelUsers) {
         const userIds = Array.from(voiceChannelUsers[channel_id] || []);
         socket.emit("voiceChannelUsersUpdate", {
            channel_id,
            users: userIds,
         });
      }
   });

   // Signal WebRTC offers/answers/candidates to other users in the same voice channel
   socket.on("webrtc-signal", ({ channel_id, to, data }) => {
      io.to(to).emit("webrtc-signal", {
         from: socket.id,
         data,
      });
   });
});

function updateVoiceChannelUsers(channel_id) {
   const userIds = Array.from(voiceChannelUsers[channel_id] || []);

   // Send to all registered sockets (not just those in voice_<channel_id>)
   for (const userId in users) {
      users[userId].forEach((socketId) => {
         io.to(socketId).emit("voiceChannelUsersUpdate", {
            channel_id,
            users: userIds,
         });
      });
   }
}

server.listen(3000, () => {
   console.log("WebSocket server running on port 3000");
});
