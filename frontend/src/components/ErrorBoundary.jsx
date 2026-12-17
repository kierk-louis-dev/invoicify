import React from "react";

/**
 * Top-level error boundary catches any render-time JavaScript error
 * and shows a friendly fallback instead of a blank white screen.
 * Usage: wrap <App /> with <ErrorBoundary /> in main.jsx.
 */
export default class ErrorBoundary extends React.Component {
  constructor(props) {
    super(props);
    this.state = { hasError: false, message: "" };
  }

  static getDerivedStateFromError(error) {
    return { hasError: true, message: error?.message || "An unexpected error occurred." };
  }

  componentDidCatch(error, info) {
    // Log to the console so it still appears in DevTools
    console.error("[ErrorBoundary]", error, info);
  }

  handleReload() {
    window.location.reload();
  }

  render() {
    if (this.state.hasError) {
      return (
        <div className="flex min-h-screen flex-col items-center justify-center gap-4 bg-gray-50 p-6 text-center">
          <div className="rounded-2xl border border-red-200 bg-white p-8 shadow-sm">
            <p className="text-lg font-semibold text-red-700">Something went wrong</p>
            <p className="mt-2 text-sm text-gray-500">{this.state.message}</p>
            <button
              onClick={this.handleReload}
              className="mt-5 rounded-lg bg-accent px-4 py-2 text-sm font-medium text-white hover:bg-accent-dark"
            >
              Reload page
            </button>
          </div>
        </div>
      );
    }
    return this.props.children;
  }
}
