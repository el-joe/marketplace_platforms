"use client";
import { ICustomerProfile } from "@/types";
import { createContext, useContext, useEffect } from "react";
import { loginFormValues } from "../components/shared/auth/login/schema";
import { registerFormValues } from "../components/shared/auth/register/schema";
import { useAuth } from "../hooks/use-auth";
import { UpdateProfilePayload } from "../services/profile";

interface IAuthContext {
  profile: ICustomerProfile | null;
  isLogged: boolean;
  isLogging: boolean;
  loginIsError: boolean;
  loginError: Error | null;
  login: (credential: loginFormValues) => void;
  logout: () => void;
  authDialogIsOpen: boolean;
  setAuthDialogIsOpen: (open: boolean) => void;
  isRegistering: boolean;
  register: (credential: registerFormValues) => void;
  registerError: Error | null;
  registerIsError: boolean;
  protectedWithAuth: <T>(fn: () => T) => T | undefined;
  updateCustomer: (data: UpdateProfilePayload) => void;
  updateCustomerError: Error | null;
  updateCustomerIsPending: boolean;
  updateCustomerIsError: boolean;
}

const initialState: IAuthContext = {
  profile: null,
  isLogged: false,
  isLogging: false,
  loginIsError: false,
  loginError: null,
  login: () => {},
  logout: () => {},
  authDialogIsOpen: false,
  setAuthDialogIsOpen: () => {},
  isRegistering: false,
  register: () => {},
  registerError: null,
  registerIsError: false,
  protectedWithAuth: () => undefined,
  updateCustomer: () => {},
  updateCustomerError: null,
  updateCustomerIsPending: false,
  updateCustomerIsError: false,
};

const authContext = createContext<IAuthContext>(initialState);

export const AuthProvider = ({
  children,
  initialIsLogged = false,
}: {
  children: React.ReactNode;
  initialIsLogged?: boolean;
}) => {
  const {
    profile,
    isLogged,
    isLogging,
    login,
    loginError,
    loginIsError,
    logout,
    authDialogIsOpen,
    setAuthDialogIsOpen,
    isRegistering,
    register,
    registerError,
    registerIsError,
    protectedWithAuth,
    updateCustomer,
    updateCustomerError,
    updateCustomerIsPending,
    updateCustomerIsError,
  } = useAuth(initialIsLogged);

  useEffect(() => {
    const params = new URLSearchParams(window.location.search);
    const ref = params.get("ref");
    if (ref && /^[A-Z0-9]{8}$/.test(ref)) {
      localStorage.setItem("_mkt_ref", ref);
    }
  }, []);

  return (
    <authContext.Provider
      value={{
        profile,
        isLogged,
        isLogging,
        login,
        loginError,
        loginIsError,
        logout,
        authDialogIsOpen,
        setAuthDialogIsOpen,
        isRegistering,
        register,
        registerError,
        registerIsError,
        protectedWithAuth,
        updateCustomer,
        updateCustomerError,
        updateCustomerIsPending,
        updateCustomerIsError,
      }}
    >
      {children}
    </authContext.Provider>
  );
};

export const useAuthContext = () => useContext(authContext);
