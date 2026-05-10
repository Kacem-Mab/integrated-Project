/**
 * Voice Recorder for Comments
 * Uses Web Speech API (built-in browser, no external API needed)
 */

class VoiceRecorder {
    constructor() {
        this.mediaRecorder = null;
        this.audioChunks = [];
        this.isRecording = false;
        this.recognition = null;
        this.initSpeechRecognition();
    }

    /**
     * Initialize Speech Recognition (Speech-to-Text)
     */
    initSpeechRecognition() {
        if ('webkitSpeechRecognition' in window || 'SpeechRecognition' in window) {
            const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
            this.recognition = new SpeechRecognition();
            this.recognition.continuous = true;
            this.recognition.interimResults = true;
            this.recognition.lang = 'en-US'; // Can be changed to 'fr-FR', 'ar-SA', etc.
        }
    }

    /**
     * Start recording audio
     */
    async startRecording(onDataAvailable, onStop) {
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            this.mediaRecorder = new MediaRecorder(stream);
            this.audioChunks = [];

            this.mediaRecorder.ondataavailable = (event) => {
                this.audioChunks.push(event.data);
                if (onDataAvailable) onDataAvailable(event.data);
            };

            this.mediaRecorder.onstop = () => {
                const audioBlob = new Blob(this.audioChunks, { type: 'audio/webm' });
                if (onStop) onStop(audioBlob);
                
                // Stop all tracks
                stream.getTracks().forEach(track => track.stop());
            };

            this.mediaRecorder.start();
            this.isRecording = true;
            
            return true;
        } catch (error) {
            console.error('Error starting recording:', error);
            alert('Microphone access denied or not available');
            return false;
        }
    }

    /**
     * Stop recording
     */
    stopRecording() {
        if (this.mediaRecorder && this.isRecording) {
            this.mediaRecorder.stop();
            this.isRecording = false;
        }
    }

    /**
     * Start speech-to-text transcription
     */
    startTranscription(onResult, onEnd) {
        if (!this.recognition) {
            alert('Speech recognition not supported in this browser. Try Chrome or Edge.');
            return false;
        }

        let finalTranscript = '';

        this.recognition.onresult = (event) => {
            let interimTranscript = '';
            
            for (let i = event.resultIndex; i < event.results.length; i++) {
                const transcript = event.results[i][0].transcript;
                if (event.results[i].isFinal) {
                    finalTranscript += transcript + ' ';
                } else {
                    interimTranscript += transcript;
                }
            }
            
            if (onResult) onResult(finalTranscript, interimTranscript);
        };

        this.recognition.onend = () => {
            if (onEnd) onEnd(finalTranscript);
        };

        this.recognition.start();
        return true;
    }

    /**
     * Stop transcription
     */
    stopTranscription() {
        if (this.recognition) {
            this.recognition.stop();
        }
    }

    /**
     * Change recognition language
     */
    setLanguage(lang) {
        if (this.recognition) {
            this.recognition.lang = lang;
        }
    }
}

// Global instance
window.voiceRecorder = new VoiceRecorder();
